<?php

namespace App\Console\Commands\Shopify;

use App\Helpers\ShopHelper;
use App\Models\Manage\ShopModel;
use App\Repositories\Manage\ShopRepository;
use App\Repositories\Shop\CustomerRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * 从 Shopify 拉取客户，按「注册同款链路」写入本地分片表：
 *   CustomerRepository::insertOrIgnore() 内部生成雪花 ID -> 按 id hash 选分片表 -> 写入。
 *
 * old-six-store 未安装 shopify/shopify-api 到 vendor，故直接用 Laravel Http 调 GraphQL Admin API。
 */
class ImportShopifyCustomers extends Command
{
    protected $signature = 'shopify:import-customers
                        {shopName : 要导入的店铺名称}
                        {--page-size=50 : 每页拉取条数}
                        {--limit=0 : 最多导入条数，0 表示不限}';

    protected $description = 'Import Shopify customers into sharded customer tables via the registration path';

    /** Shopify Admin GraphQL 版本，与 old-six-php 的 ShopifyApiConstant::VERSION 保持一致 */
    private const API_VERSION = '2025-04';

    private const CUSTOMER_QUERY = <<<'GRAPHQL'
    query CustomerList($first: Int!, $after: String) {
        customers(first: $first, after: $after) {
            nodes {
                id
                firstName
                lastName
                state
                createdAt
                updatedAt
                verifiedEmail
                defaultEmailAddress { emailAddress marketingState }
                defaultPhoneNumber { phoneNumber marketingState marketingCollectedFrom }
                defaultAddress { countryCodeV2 }
            }
            pageInfo {
                hasNextPage
                endCursor
            }
        }
    }
    GRAPHQL;

    public function handle(
        ShopRepository $shopRepository,
        CustomerRepository $customerRepository
    ) {
        $shopName = (string) $this->argument('shopName');
        $shop = $shopRepository->getPlainShopList()
            ->first(fn ($s) => $s->shop_name === $shopName);
        if (! $shop) {
            $this->error("Shop not found: {$shopName}");
            return self::FAILURE;
        }

        $pageSize = max(1, min(250, (int) $this->option('page-size')));
        $limit = max(0, (int) $this->option('limit'));

        // 切库：insertOrIgnore 走 mysql_shop 连接，必须在查库前初始化
        ShopHelper::init($shop);

        $imported = 0;
        $skipped = 0;
        $failed = 0;
        $after = null;

        try {
            do {
                $page = $this->fetchPage($shop, $pageSize, $after);

                foreach ($page['nodes'] as $node) {
                    if ($limit > 0 && $imported >= $limit) {
                        break 2;
                    }

                    $attrs = $this->mapToCustomerAttrs($node);
                    if ($attrs === null) {
                        // 无邮箱：DB 里 email 是 NOT NULL，跳过
                        $skipped++;
                        continue;
                    }

                    // 与注册一致：先按 email 查，已存在则跳过。
                    // 分片按雪花 id 路由，uk_email 只保证片内唯一，重复导入会跨片产生重复 email。
                    if ($customerRepository->findByEmail($attrs['email'])) {
                        $skipped++;
                        continue;
                    }

                    try {
                        // 注册同款链路：内部生成雪花 ID + 按 id hash 选分片表 + insertOrIgnore
                        $customerRepository->insertOrIgnore($attrs);
                        $imported++;
                    } catch (Throwable $e) {
                        $failed++;
                        $this->warn("导入失败 {$attrs['email']}: {$e->getMessage()}");
                    }
                }

                $after = ! empty($page['pageInfo']['hasNextPage'])
                    ? $page['pageInfo']['endCursor']
                    : null;
            } while ($after !== null);
        } catch (Throwable $e) {
            $this->error("Shopify 拉取失败: {$e->getMessage()}");
            return self::FAILURE;
        }

        $this->info("导入完成: imported={$imported}, skipped={$skipped}, failed={$failed}");
        return self::SUCCESS;
    }

    /** 分页拉取 Shopify 客户 */
    private function fetchPage(ShopModel $shop, int $first, ?string $after): array
    {
        $url = rtrim((string) $shop->shop_domain, '/')
            . '/admin/api/' . self::API_VERSION . '/graphql.json';

        $response = Http::withHeaders([
            'X-Shopify-Access-Token' => (string) $shop->admin_access_token,
        ])->post($url, [
            'query' => self::CUSTOMER_QUERY,
            'variables' => ['first' => $first, 'after' => $after],
        ]);

        if ($response->failed()) {
            throw new \RuntimeException("HTTP {$response->status()}: " . $response->body());
        }

        $body = $response->json();
        if (! empty($body['errors'])) {
            throw new \RuntimeException(json_encode($body['errors'], JSON_UNESCAPED_UNICODE));
        }

        return $body['data']['customers'];
    }

    /**
     * Shopify 节点 -> 分片表字段映射。
     * 返回 null 表示这条没有邮箱，应跳过。
     */
    private function mapToCustomerAttrs(array $node): ?array
    {
        $email = strtolower(trim((string) ($node['defaultEmailAddress']['emailAddress'] ?? '')));
        if ($email === '') {
            return null;
        }

        $gid = (string) ($node['id'] ?? '');

        return [
            'email'                    => $email,
            'password'                 => null, // Shopify 客户走 OIDC，无本地密码
            'first_name'               => $node['firstName'] ?? null,
            'last_name'                => $node['lastName'] ?? null,
            'phone'                    => $node['defaultPhoneNumber']['phoneNumber'] ?? null,
            'country_code'             => $node['defaultAddress']['countryCodeV2'] ?? null,
            'state'                    => $node['state'] ?? 'ENABLED',
            'shopify_gid'              => $gid ?: null,
            'shopify_customer_id'      => $gid ? (int) basename($gid) : null,
            'shopify_created_at'       => $this->toTimestamp($node['createdAt'] ?? null),
            'shopify_updated_at'       => $this->toTimestamp($node['updatedAt'] ?? null),
            'email_marketing_state'    => $node['defaultEmailAddress']['marketingState'] ?? null,
            'phone_marketing_state'    => $node['defaultPhoneNumber']['marketingState'] ?? null,
            'marketing_collected_from' => $node['defaultPhoneNumber']['marketingCollectedFrom'] ?? null,
            'email_verified_at'        => ! empty($node['verifiedEmail']) ? time() : null,
            'register_device_platform' => 'shopify', // 来源固定：对齐 mmos 的 SOURCE_SHOPIFY
            // 其余会员字段（level/reg_type/channel/VIP 时间等）Shopify 无数据来源，保持默认/NULL
            // is_email_subscribed 是登录页勾选字段，Shopify 无对应，保持 NULL
            // created_at / updated_at 由 insertOrIgnore 统一写当前时间
        ];
    }

    /** ISO8601 -> Unix 秒 */
    private function toTimestamp(?string $iso): ?int
    {
        if (! $iso) {
            return null;
        }
        $ts = strtotime($iso);
        return $ts === false ? null : $ts;
    }
}
