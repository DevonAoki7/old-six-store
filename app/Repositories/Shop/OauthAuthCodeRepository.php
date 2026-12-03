<?php

namespace App\Repositories\Shop;

use App\Models\Shop\OauthAuthCodeModel;

class OauthAuthCodeRepository
{
    protected OauthAuthCodeModel $oauthAuthCodeModel;

    public function __construct(OauthAuthCodeModel $oauthAuthCodeModel)
    {
        $this->oauthAuthCodeModel = $oauthAuthCodeModel;
    }

    public function create(array $data): OauthAuthCodeModel
    {
        return $this->oauthAuthCodeModel->create($data);
    }
}
