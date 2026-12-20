<?php

namespace App\Services\External\Shopify\Services\CustomerServices;

use App\Services\External\Shopify\Graphql\CustomerByEmail;
use App\Services\External\Shopify\Services\BaseServices;
use RuntimeException;

/**
 * 按 email 查单个 Shopify 客户，返回 gid（gid://shopify/Customer/123456）。
 * 用法：new GetShopifyCustomerByEmail($shopName)->getGid($email)
 */
class GetShopifyCustomerByEmail extends BaseServices
{
    public function getGid(string $email): ?string
    {
        $response = $this->getGraphqlClient()->query(
            data: [
                'query' => CustomerByEmail::$query,
                'variables' => [
                    // email 搜索语法：加引号做精确匹配，避免特殊字符干扰
                    'query' => 'email:"' . $email . '"',
                ],
            ],
            tries: 3,
        );

        $body = $response->getDecodedBody();

        // GraphQL 业务错误（权限、字段不存在等）-> 抛异常，交给队列重试
        if (! empty($body['errors'])) {
            throw new RuntimeException(
                json_encode($body['errors'], JSON_UNESCAPED_UNICODE)
            );
        }

        return $body['data']['customers']['nodes'][0]['id'] ?? null;
    }
}
