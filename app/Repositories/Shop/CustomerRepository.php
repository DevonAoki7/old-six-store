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

        $config = CustomerHashConfigModel::where(fn ($q) => $q->whereNull('min_id')->orWhere('min_id', '<=', $id))
            ->where(fn ($q) => $q->whereNull('max_id')->orWhere('max_id', '>', $id))
            ->orderByDesc('version')
            ->firstOrFail();

        $slot = CustomerIdHelper::hashValue((string) $id, (int) $config->shard_num);

        $map = CustomerHashMapModel::where('version', $config->version)
            ->where('hash_value', $slot)
            ->firstOrFail();

        $now = time();
        $inserted = $this->customerModel
            ->setTable($map->table_name)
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
            ->setTable($map->table_name)
            ->where('id', $id)
            ->first();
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
}
