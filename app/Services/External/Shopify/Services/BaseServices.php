<?php

namespace App\Services\External\Shopify\Services;

use App\Models\Manage\ShopModel;
use App\Repositories\Manage\ShopRepository;
use RuntimeException;
use Shopify\Auth\FileSessionStorage;
use Shopify\Clients\Graphql;
use Shopify\Context;
use Shopify\Utils;

/**
 * 对齐 old-six-php 的同名基类：负责 SDK 上下文初始化 + 提供 Graphql client。
 * 差异：store 没有 ShopBusiness，改用 ShopRepository::find() 取店铺。
 */
class BaseServices
{
    public ShopModel $shop;
    public ?Graphql $client = null;

    public function __construct(string $shopName)
    {
        if (trim($shopName) === '') {
            throw new RuntimeException('Shop name is required.');
        }

        $shop = app(ShopRepository::class)->find(['shop_name' => $shopName]);
        if ($shop === null) {
            throw new RuntimeException("找不到店铺：{$shopName}");
        }

        $this->shop = $shop;
        $this->init($shop);
    }

    public function init(ShopModel $shop): void
    {
        Context::initialize(
            apiKey: (string) $shop->admin_client_id,
            apiSecretKey: (string) $shop->admin_access_token,
            scopes: 'read_customers',
            hostName: 'admin.example.com',
            sessionStorage: new FileSessionStorage(storage_path('shopify_sessions')),
            apiVersion: '2025-04', // 与 ImportShopifyCustomers / old-six-php 的 ShopifyApiConstant::VERSION 一致
            isEmbeddedApp: false,
            isPrivateApp: true, // custom/private app 关键：此时 token 取 apiSecretKey
        );
    }

    public function getGraphqlClient(): Graphql
    {
        if (! $this->client) {
            $shopDomain = Utils::sanitizeShopDomain($this->shop->shop_domain);
            if ($shopDomain === null) {
                throw new RuntimeException('无效的 Shopify 店铺域名');
            }
            $this->client = new Graphql($shopDomain);
        }

        return $this->client;
    }
}
