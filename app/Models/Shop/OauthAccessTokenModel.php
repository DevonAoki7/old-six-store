<?php

namespace App\Models\Shop;

use App\Models\BaseShopModel;

class OauthAccessTokenModel extends BaseShopModel
{
    protected $table = 'oauth_access_tokens';

    protected $dateFormat = 'U';

    protected $fillable = [
        'token',
        'code_id',
        'user_id',
        'client_id',
        'scopes',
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
