<?php

namespace App\Business\Shop;

use App\Helpers\ShopHelper;
use App\Models\Shop\CustomerModel;
use App\Repositories\Shop\CustomerRepository;
use App\Services\Elasticsearch\EsClient;
use Illuminate\Support\Facades\Log;

class CustomerEsBusiness
{
    protected EsClient $esClient;
    protected CustomerRepository $customerRepository;

    public function __construct(
        CustomerRepository $customerRepository,
        EsClient $esClient
    )
    {
        $this->customerRepository = $customerRepository;
        $this->esClient = $esClient;
    }

    public function reSync(string $shopName)
    {
        $alias = "{$shopName}_customer";
        $oldIndexes = $this->resolveOldIndexes($alias);
        $newIndex  = $this->createNewIndex($shopName);
        $stats     = $this->fillData($newIndex);

        if ($stats['fail'] > 0) {
            throw new \RuntimeException("ES 灌数据失败 {$stats['fail']} 条，中止切别名");
        }

        $this->esClient->refresh($newIndex);
        $this->esClient->switchAlias($alias, $oldIndexes, $newIndex);

        try {
            $this->esClient->deleteIndexes($oldIndexes);
        } catch (\Throwable $e) {
            Log::error('ES 旧索引删除失败', [
                'indexes' => $oldIndexes,
                'msg' => $e->getMessage(),
            ]);
        }
        return $stats;
    }

    /**
     * 单个用户同步到 ES（注册成功后调用）。
     *
     * 复用全量同步同一套 filterFields，保证字段白名单和类型转换规则一致。
     * 目标写别名 {shopName}_customer，ES 自动路由到当前真名索引，
     * 全量重建切别名后这里无需改动。
     */
    public function syncOne(CustomerModel $customer): array
    {
        $shopName = ShopHelper::getShop()->shop_name;
        $alias = "{$shopName}_customer";

        // 别名不存在（还没跑过全量同步）时不能写：ES 的 auto_create_index 会把别名当真名
        // 索引自动建出来，之后 reSync 切别名会因"别名与真名索引同名"失败。跳过即可，
        // 该用户会在后续全量同步时补进去。
        $aliasResult = $this->esClient->getAlias($alias);
        if ($aliasResult['status'] !== 200) {
            Log::warning('ES 别名不存在，跳过单条同步', [
                'alias' => $alias,
                'status' => $aliasResult['status'],
                'customer_id' => $customer->id,
            ]);
            return [];
        }

        return $this->esClient->index(
            $alias,
            $customer->id,
            $this->filterFields($customer->toArray())
        );
    }

    private function resolveOldIndexes(string $alias): array
    {
        // GET /_alias/{alias} → ['status' => int, 'body' => array]
        $result = $this->esClient->getAlias($alias);
        $status = $result['status'];

        // 首次同步时别名不存在，ES 返回 404，当作空
        if ($status === 404) {
            return [];
        }
        // 网络不通 / ES 挂了 / 其它 4xx、5xx —— 不能当空处理，往上抛
        if ($status >= 400) {
            throw new \RuntimeException("查询 ES 别名失败：{$alias}, status={$status}");
        }

        // 2xx 时 body 形如：
        // {
        //   "justfab-us_customer_1765543200": {
        //     "aliases": { "justfab-us_customer": {} }
        //   }
        // }
        // 外层 key 就是要删的旧真名索引
        $oldIndexes = array_keys($result['body'] ?? []);

        if (empty($oldIndexes)) {
            Log::warning("ES 别名 {$alias} 查询成功但未指向任何索引", ['body' => $result['body']]);
        }

        return $oldIndexes;
    }
    /**
     * 全量重建第 1 步：读 mapping 定义，建新真名索引。
     *
     * @return string 新真名索引名（灌数据、切别名都要用）
     */
    private function createNewIndex(string $shopName): string
    {
        // 1. 真名带时间戳后缀，保证每次重建不重名
        $realIndex = "{$shopName}_customer_" . time();

        // 2. 读 mapping 定义（JSON 是唯一权威来源）
        $jsonPath = base_path('database/es/customer_index.json');
        $json = file_get_contents($jsonPath);
        if ($json === false) {
            throw new \RuntimeException("读取 ES mapping 定义失败：{$jsonPath}");
        }

        $body = json_decode($json, true);
        if (! is_array($body) || ! isset($body['settings'], $body['mappings']['properties'])) {
            throw new \RuntimeException("ES mapping 定义格式非法：{$jsonPath}");
        }

        // 3. 建索引（失败必须中断，否则后面往不存在的索引灌数据）
        $this->esClient->createIndex($realIndex, $body);

        return $realIndex;
    }

    /**
     * 全量重建第 2 步：遍历分片，游标分页读 customer，灌进新索引。
     * 只写新真名索引，不切别名、不删旧索引。
     *
     * @return array{success:int, fail:int}
     */
    private function fillData(string $realIndex, int $batch = 1000): array
    {
        $tables = $this->customerRepository->getShardTables();
        $totalSuccess = $totalFail = 0;

        foreach ($tables as $table) {
            $cursor = 0;
            while (true) {
                $rows = $this->customerRepository->getByCursor($table, $cursor, $batch);
                if ($rows->isEmpty()) {
                    break;
                }

                $docs = [];
                foreach ($rows as $row) {
                    // toArray() 按 dateFormat='U' 把时间输出成 Unix 秒，对上 mapping 的 integer
                    $docs[(string) $row->id] = $this->filterFields($row->toArray());
                }

                [$success, $fail] = $this->writeBatch($realIndex, $docs);
                $totalSuccess += $success;
                $totalFail += $fail;

                $cursor = $rows->last()->id;
            }
        }

        return ['success' => $totalSuccess, 'fail' => $totalFail];
    }

    /**
     * 写一批并检查 errors：逐条看 items[].index.status，顶层 errors 只是布尔总开关。
     *
     * @return array{0:int, 1:int} [成功数, 失败数]
     */
    private function writeBatch(string $realIndex, array $docs): array
    {
        $result = $this->esClient->bulk($realIndex, $docs);

        // bulk 返回体没有 items，说明不是正常的 bulk 响应（网络错误 / ES 拒绝），不能当成功
        if (! array_key_exists('items', $result)) {
            throw new \RuntimeException('ES bulk 返回体异常：' . json_encode($result, JSON_UNESCAPED_UNICODE));
        }

        $success = $fail = 0;
        foreach ($result['items'] as $item) {
            $status = $item['index']['status'] ?? 0;
            if ($status >= 200 && $status < 300) {
                $success++;
            } else {
                $fail++;
                Log::warning('ES bulk 单条写入失败', ['item' => $item]);
            }
        }

        return [$success, $fail];
    }

    /**
     * 字段白名单：只留 mapping 里定义的字段，password 不在其中自然被挡掉。
     * TINYINT(1) 经 toArray() 是 int 0/1，ES boolean 只收 true/false，按 mapping 类型转。
     */
    public function filterFields(array $row): array
    {
        static $properties = null;
        if ($properties === null) {
            $body = json_decode(file_get_contents(base_path('database/es/customer_index.json')), true);
            $properties = $body['mappings']['properties'] ?? [];
        }

        $data = array_intersect_key($row, $properties);
        foreach ($properties as $field => $def) {
            // isset 对 null 为 false，is_email_subscribed 的 NULL 原样保留（ES 视为字段缺失）
            if (! isset($data[$field])) {
                continue;
            }
            $type = $def['type'] ?? '';
            if ($type === 'boolean') {
                // TINYINT(1) 的 0/1 → true/false，ES boolean 不收数字
                $data[$field] = (bool) $data[$field];
            } elseif ($type === 'integer' && ! is_numeric($data[$field])) {
                // dateFormat='U' 的字段经 toArray() 变成 ISO8601 字符串，ES integer 要数字
                $ts = strtotime($data[$field]);
                if ($ts !== false) {
                    $data[$field] = $ts;
                }
            }
        }

        return $data;
    }
}