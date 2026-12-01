<?php

namespace App\Models\Manage;

use Illuminate\Database\Eloquent\Model;

class CustomerHashConfigModel extends Model
{
    protected $table = 'customer_hash_configs';

    // created_at / updated_at 是 int 存 Unix 秒，不设置会按 'Y-m-d H:i:s' 写入
    protected $dateFormat = 'U';
}
