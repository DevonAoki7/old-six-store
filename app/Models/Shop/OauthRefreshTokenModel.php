<?php

namespace App\Models\Shop;

use App\Models\BaseShopModel;

class OauthRefreshTokenModel extends BaseShopModel
{
    protected $table = 'oauth_refresh_tokens';

    protected $dateFormat = 'U';

    protected $fillable = [
        'token',
        'access_token_id',
        'revoked',
        'expires_at',
    ];

    protected $hidden = [
        'token',
    ];

    protected $casts = [
        'revoked' => 'boolean',
        'expires_at' => 'integer',
    ];
}
