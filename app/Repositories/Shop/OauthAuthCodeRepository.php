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
    public function findByCode(string $code): ?OauthAuthCodeModel
    {
        return $this->oauthAuthCodeModel->where('code', $code)->first();
    }
    public function occupy(int $id): int
    {
        return $this->oauthAuthCodeModel
            ->where('id', $id)
            ->where('revoked', 0)
            ->update(['revoked' => 1]);
    }
}
