<?php

namespace App\Repositories\Shop;

use App\Helpers\CustomerIdHelper;
use App\Models\Manage\CustomerHashConfigModel;
use App\Models\Manage\CustomerHashMapModel;
use App\Models\Shop\CustomerModel;

class CustomerRepository
{
    protected CustomerModel $customerModel;

    public function __construct(CustomerModel $customerModel)
    {
        $this->customerModel = $customerModel;
    }

    /**
     * 有就忽略、没有就插入。
     *
     * 路由：雪花 id -> customer_hash_configs 按 [min_id, max_id) 选 version/shard_num
     *      -> hashValue(id, shard_num) 得 slot -> customer_hash_maps(version, hash_value)
     *      -> 拿 table_name -> setTable -> insertOrIgnore。
     *
     * 连接由 ShopInit/ShopInitOidc 中间件调用 ShopHelper::init() 时设好（mysql_shop 指向当前店业务库），
     * CustomerModel 继承 BaseShopModel 已固定该连接，这里只负责选哪张分片表。
     * 配置表 Model 放 Manage 目录，走默认 mysql 连接（基础库），不受 mysql_shop 影响。
     */
    public function insertOrIgnore(array $attrs): ?CustomerModel
    {
        $id = CustomerIdHelper::generateId();

        // 配置/映射缺失是服务端配置错误，保持原来 firstOrFail 的"必须存在"语义
        $table = $this->resolveTableById($id)
            ?? throw new \RuntimeException('Customer shard config not found for id: ' . $id);

        $now = time();
        $inserted = $this->customerModel
            ->setTable($table)
            ->insertOrIgnore(array_merge($attrs, [
                'id'         => $id,
                'created_at' => $now,
                'updated_at' => $now,
            ]));

        if (! $inserted) {
            // 被唯一键忽略，捞回已存在的那条
            return isset($attrs['email']) ? $this->findByEmail($attrs['email']) : null;
        }

        return $this->customerModel
            ->setTable($table)
            ->where('id', $id)
            ->first();
    }

    /**
     * 按 id 定位分片表并查用户。供 UserProvider::retrieveById() 恢复 session 使用。
     */
    public function findById(int|string $id): ?CustomerModel
    {
        $table = $this->resolveTableById($id);

        return $table
            ? $this->customerModel->setTable($table)->where('id', $id)->first()
            : null;
    }

    /**
     * email 不是分片键（片内 unique），没有 email 索引层时只能逐片点查。
     * 命中即返回，最多 5 次索引查找，不是全表扫。
     */
    public function findByEmail(string $email): ?CustomerModel
    {
        $tables = CustomerHashMapModel::distinct()->pluck('table_name');
        $query = null;
        foreach ($tables as $table) {
            $part = $this->customerModel->setTable($table)->where('email', $email);
            $query === null ? $query = $part : $query->union($part);
        }

        return $query->first();
    }

    /**
     * id -> 分片表名：按 [min_id, max_id) 选最新 version/shard_num，
     * 算 slot 后查 customer_hash_maps(version, hash_value) 得 table_name。
     * 越界或无映射返回 null，由调用方决定是忽略还是报错。
     */
    private function resolveTableById(int|string $id): ?string
    {
        $config = CustomerHashConfigModel::where(fn ($q) => $q->whereNull('min_id')->orWhere('min_id', '<=', $id))
            ->where(fn ($q) => $q->whereNull('max_id')->orWhere('max_id', '>', $id))
            ->orderByDesc('version')
            ->first();

        if (! $config) {
            return null;
        }

        $slot = CustomerIdHelper::hashValue((string) $id, (int) $config->shard_num);
        $map = CustomerHashMapModel::where('version', $config->version)
            ->where('hash_value', $slot)
            ->first();

        return $map?->table_name;
    }

    /**
     * 全部分片表名（走默认 mysql 连接，不受 mysql_shop 影响）。
     * 和 findByEmail() 里取表名的方式一致。
     */
    public function getShardTables(): array
    {
        return CustomerHashMapModel::distinct()->pluck('table_name')->all();
    }

    /**
     * 按游标查一批：id > afterId，id 升序，用于全量遍历不漏数据。
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, CustomerModel>
     */
    public function getByCursor(string $table, int $afterId, int $limit)
    {
        return $this->customerModel->setTable($table)
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

}
