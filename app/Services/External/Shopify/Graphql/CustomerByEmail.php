<?php

namespace App\Services\External\Shopify\Graphql;

class CustomerByEmail
{
    /**
     * 按 email 精确查单个客户。
     * Shopify 的 query 参数用搜索语法（email:xxx），不是 GraphQL 原生过滤。
     */
    public static $query = <<<'GRAPHQL'
        query CustomerByEmail($query: String!) {
            customers(first: 1, query: $query) {
                nodes {
                    id
                    defaultEmailAddress {
                        emailAddress
                    }
                }
            }
        }
        GRAPHQL;
}
