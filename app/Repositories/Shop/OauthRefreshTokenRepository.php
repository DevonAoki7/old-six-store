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

    public function findByToken(string $token): ?OauthRefreshTokenModel
    {
        return $this->oauthRefreshTokenModel->where('token', $token)->first();
    }
}
