<?php

namespace App\Models\Shop;

use App\Models\BaseShopModel;

class OauthAuthCodeModel extends BaseShopModel
{
    protected $table = 'oauth_auth_codes';

    protected $dateFormat = 'U';

    protected $fillable = [
        'code',
        'user_id',
        'client_id',
        'redirect_uri',
        'scopes',
        'code_challenge',
        'code_challenge_method',
        'nonce',
        'revoked',
        'expires_at',
    ];

    protected $hidden = [
        'code',
    ];

    protected $casts = [
        'revoked' => 'boolean',
        'expires_at' => 'integer',
    ];
}
