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
}
