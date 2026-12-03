<?php

namespace App\Repositories\Shop;

use App\Models\Shop\OauthRefreshTokenModel;

class OauthRefreshTokenRepository
{
    protected OauthRefreshTokenModel $oauthRefreshTokenModel;

    public function __construct(OauthRefreshTokenModel $oauthRefreshTokenModel)
    {
        $this->oauthRefreshTokenModel = $oauthRefreshTokenModel;
    }

    public function create(array $data): OauthRefreshTokenModel
    {
        return $this->oauthRefreshTokenModel->create($data);
    }
}
