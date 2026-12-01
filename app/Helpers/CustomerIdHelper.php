<?php

namespace App\Helpers;

use \wantp\Snowflake\IdWorker;

/**
 * 顾客 ID 生成与分片槽位计算。
 *
 * ID 由 wantp/snowflake 生成（41 时间戳 + 5 数据中心 + 5 机器 + 12 序列），
 * 时间有序，是 customer_hash_configs 按 [min_id, max_id) 扩片的前提。
 */
class CustomerIdHelper
{
    /** 生成雪花 ID（应用侧生成，库不自增） */
    public static function generateId(): int
    {
        $redis = config('database.redis.default');

        return (int) IdWorker::getIns(
            (int) config('app.customer_data_center_id', 0),
            (int) config('app.customer_id_machine_id', 0)
        )->setRedisCountServer([
            'host'    => $redis['host'],
            'port'    => (int) $redis['port'],
            'dbIndex' => (int) $redis['database'],
            'auth'    => $redis['password'] ?: null,
        ])->id();
    }

    /** 槽位 = hash32(id) % shard_num；'123' 且 5 片 → 2 */
    public static function hashValue(string $id, int $shardNum): int
    {
        return crc32($id) % $shardNum;
    }
}
