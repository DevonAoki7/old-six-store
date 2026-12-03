<?php

namespace App\Models\Shop;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;

use App\Models\BaseShopModel;

class CustomerModel extends BaseShopModel implements Authenticatable
{
    use AuthenticatableTrait;
    public $incrementing = false; // 禁用主键自增（因为用雪花id）

    protected $dateFormat = 'U'; // created_at / updated_at 存 Unix 秒
}
