<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 给已存在的 customer_shard_0..4 补 country_code。
 *
 * 分片表在业务库，执行时要把 DB_DATABASE 指向具体店铺库，例如：
 *   docker exec -w /var/www/html store-fpm sh -c 'DB_DATABASE=old_six_us php artisan migrate'
 */
return new class extends Migration
{
    public function up(): void
    {
        for ($slot = 0; $slot < 5; $slot++) {
            $tableName = "customer_shard_{$slot}";

            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'country_code')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->string('country_code', 8)
                    ->nullable()
                    ->after('phone')
                    ->comment('注册/首次登录时的市场国家简码');
            });
        }
    }

    public function down(): void
    {
        for ($slot = 0; $slot < 5; $slot++) {
            $tableName = "customer_shard_{$slot}";

            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'country_code')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('country_code');
            });
        }
    }
};
