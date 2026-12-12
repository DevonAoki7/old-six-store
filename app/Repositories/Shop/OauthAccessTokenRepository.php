<?php

namespace App\Repositories\Shop;

use App\Models\Shop\OauthAccessTokenModel;

class OauthAccessTokenRepository
{
    protected OauthAccessTokenModel $oauthAccessTokenModel;

    public function __construct(OauthAccessTokenModel $oauthAccessTokenModel)
    {
        $this->oauthAccessTokenModel = $oauthAccessTokenModel;
    }

    public function create(array $data): OauthAccessTokenModel
    {
        return $this->oauthAccessTokenModel->create($data);
    }

    public function findById(int $id): ?OauthAccessTokenModel
    {
        return $this->oauthAccessTokenModel->find($id);
    }

    public function revoke(int $id): int
    {
        return $this->oauthAccessTokenModel
            ->where('id', $id)
            ->where('revoked', 0)
            ->update(['revoked' => 1]);
    }
}
