<?php

namespace App\Http\Requests\Shop;

use App\Enums\OidcCode;
use App\Exceptions\OidcException;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class TokenRequest extends BaseRequest
{
    public function rules(): array
    {
        // client_secret_basic 时凭证在 Authorization 头里，body 里可以不带；
        // 否则按 client_secret_post 要求 body 必须带 client_id / client_secret。
        $hasBasicAuth = $this->hasHeader('Authorization')
            && str_starts_with((string) $this->header('Authorization'), 'Basic ');

        // 两种 grant 的授权凭证不同，按 grant_type 条件必填：
        // authorization_code 带 code + redirect_uri；refresh_token 带 refresh_token。
        $isCodeGrant = $this->input('grant_type') === 'authorization_code';
        $isRefreshGrant = $this->input('grant_type') === 'refresh_token';

        return [
            'grant_type' => ['required', 'string', 'in:authorization_code,refresh_token'],
            'code' => [Rule::requiredIf($isCodeGrant), 'sometimes', 'string'],
            'redirect_uri' => [Rule::requiredIf($isCodeGrant), 'sometimes', 'url'],
            'code_verifier' => ['nullable', 'string', 'regex:/^[A-Za-z0-9\-._~]{43,128}$/'],
            'refresh_token' => [Rule::requiredIf($isRefreshGrant), 'sometimes', 'string'],
            'client_id' => [Rule::requiredIf(! $hasBasicAuth), 'sometimes', 'string'],
            'client_secret' => [Rule::requiredIf(! $hasBasicAuth), 'sometimes', 'string'],
        ];
    }

    /**
     * token 端点的错误必须是 OAuth 错误 JSON，不能用 Laravel 默认的 422 校验结构。
     */
    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors();

        throw new OidcException(
            $errors->has('grant_type') ? OidcCode::UNSUPPORTED_GRANT_TYPE : OidcCode::INVALID_REQUEST,
            'token request validation failed: ' . json_encode($errors->toArray()),
            Response::HTTP_BAD_REQUEST
        );
    }
}
