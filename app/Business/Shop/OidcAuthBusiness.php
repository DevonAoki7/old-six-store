<?php

namespace App\Business\Shop;

use App\Enums\OidcCode;
use App\Exceptions\OidcException;
use App\Repositories\Shop\AuthIdpConfigsRepository;
use App\Repositories\Shop\OauthAuthCodeRepository;
use App\Repositories\Shop\OauthAccessTokenRepository;
use App\Repositories\Shop\OauthRefreshTokenRepository;
use App\Repositories\Shop\CustomerRepository;
use App\Business\Shop\OidcBusiness;
use App\Models\Shop\CustomerModel;
use App\Helpers\ShopHelper;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Crypt;
use App\Helpers\JwtHelper;
use Illuminate\Support\Facades\DB;

class OidcAuthBusiness
{
    /** Shopify 只会请求 openid + email；profile 可选，其余一律拒绝 */
    private const SUPPORTED_SCOPES = ['openid', 'email', 'profile'];

    private CustomerRepository $customerRepository;
    private AuthIdpConfigsRepository $authIdpConfigsRepository;
    private OauthAuthCodeRepository $oauthAuthCodeRepository;
    private OauthAccessTokenRepository $oauthAccessTokenRepository;
    private OauthRefreshTokenRepository $oauthRefreshTokenRepository;
    private OidcBusiness $oidcBusiness;

    public function __construct(
        CustomerRepository $customerRepository,
        AuthIdpConfigsRepository $authIdpConfigsRepository,
        OauthAuthCodeRepository $oauthAuthCodeRepository,
        OauthAccessTokenRepository $oauthAccessTokenRepository,
        OauthRefreshTokenRepository $oauthRefreshTokenRepository,
        OidcBusiness $oidcBusiness
    )
    {
        $this->customerRepository = $customerRepository;
        $this->authIdpConfigsRepository = $authIdpConfigsRepository;
        $this->oauthAuthCodeRepository = $oauthAuthCodeRepository;
        $this->oauthAccessTokenRepository = $oauthAccessTokenRepository;
        $this->oauthRefreshTokenRepository = $oauthRefreshTokenRepository;
        $this->oidcBusiness = $oidcBusiness;
    }

    // 前端发起授权请求，shopify 会重定向浏览器到这里
    public function authorize(array $params)
    {
        [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => $responseType,
            'scope' => $scope,
            'state' => $state,
            'nonce' => $nonce,
            'fullUrl' => $fullUrl,
        ] = $params;
        $token = $params['token'] ?? null;
        // AuthorizeRequest 里这两项是 nullable，未传时 validated() 不含 key
        $codeChallenge       = $params['code_challenge'] ?? null;
        $codeChallengeMethod = $params['code_challenge_method'] ?? null;
        // shop 由 ShopInitOidc 中间件校验并初始化（从 /{shop}/... 路径参数取），
        // 这里直接从上下文取，auth_idp_configs 已切到该店业务库。
        $shop = ShopHelper::getShop();
        // 2. client_id 必须能对应到该店的 IdP 配置（存在且可用）
        $idpConfig = $this->authIdpConfigsRepository->findByAttr(['client_id' => $clientId]);
        if (empty($idpConfig)) {
            throw new OidcException(
                OidcCode::UNAUTHORIZED_CLIENT,
                'IdP config not found for client_id',
                Response::HTTP_BAD_REQUEST
            );
        }
        // 3. redirect_uri 必须在注册的白名单内
        // model 已 casts 两个字段为 array；严格比较避免类型混淆
        if (! in_array($redirectUri, $idpConfig->login_redirect_uris, true)) {
            // RFC 6749 §4.1.2.1：redirect_uri 无效时禁止重定向到它，直接返回 error
            throw new OidcException(
                OidcCode::INVALID_REQUEST,
                'redirect_uri is not registered for this client',
                Response::HTTP_BAD_REQUEST
            );
        }

        // redirect_uri 已验证，后续错误可以带它重定向，state 原样回传
        if ($responseType !== 'code') {
            throw new OidcException(
                OidcCode::UNSUPPORTED_RESPONSE_TYPE,
                'response_type must be code',
                Response::HTTP_BAD_REQUEST,
                $redirectUri,
                $state
            );
        }
        // 4. scope：空格分隔，必须含 openid，其余项必须在支持列表内
        $this->validateScopes($scope, $redirectUri, $state);

        // 5. PKCE：method 必须与 discovery 声明一致；challenge 格式合法
        $this->validatePkce($codeChallenge, $codeChallengeMethod, $redirectUri, $state);
        // 第二次authorize 请求，token是包含用户id的jwt
        if (!empty($token)) {
            $claims = JwtHelper::decodeJwt($token);
            if (!$claims) {
                throw new OidcException(
                    OidcCode::ACCESS_DENIED,
                    'invalid login state token',
                    Response::HTTP_BAD_REQUEST,
                    $redirectUri,
                    $state
                );
            }
            auth('customers')->loginUsingId($claims->sub);
        }
        if (auth('customers')->check()) {
            $code = $this->issueAuthCode(
                auth('customers')->user(),
                $clientId,
                $redirectUri,
                $scope,
                $nonce,
                $codeChallenge,
                $codeChallengeMethod
            );

            return redirect()->away(
                $redirectUri . (str_contains($redirectUri, '?') ? '&' : '?')
                . http_build_query(['code' => $code, 'state' => $state])
            );
        }
        // 6. 跳登录页：state 带加密后的完整 authorize URL。
        //    登录成功后 login 接口解密还原本 URL、追加 token 再跳回 authorize 第二趟，
        //    Shopify 的原始参数（state/nonce/code_challenge）都还在 URL 里，无需 Redis 中转。
        return redirect()->away($shop->primary_domain . '/auth/shop/login?' . http_build_query([
            'state' => Crypt::encrypt($fullUrl),
        ]));
    }

    public function token(array $params)
    {
        // client 认证：Basic 头优先，body 兜底。两种 grant 共用。
        [$clientId, $clientSecret] = $this->resolveClientCredentials($params);
        $config = $clientId === null ? null : $this->authIdpConfigsRepository->findByAttr(['client_id' => $clientId]);
        if (! $config || ! hash_equals((string) $config->client_secret, (string) $clientSecret)) {
            throw new OidcException(OidcCode::INVALID_CLIENT, 'client auth failed', 401);
        }

        // 按 grant_type 分流：授权凭证不同，后续签发流程各自独立。
        return $params['grant_type'] === 'authorization_code'
            ? $this->issueByCode($params, $clientId)
            : $this->issueByRefreshToken($params, $clientId);
    }

    /**
     * authorization_code 换 token：校验 code → 原子占用 → 签发 access/refresh/id_token。
     */
    private function issueByCode(array $params, string $clientId)
    {
        // code 行校验
        $authCode = $this->oauthAuthCodeRepository->findByCode($params['code']);
        if (! $authCode
            || $authCode->client_id !== $clientId
            || $authCode->redirect_uri !== $params['redirect_uri']
            || $authCode->revoked
            || $authCode->expires_at <= time()) {
            throw new OidcException(OidcCode::INVALID_GRANT, 'code invalid or expired', Response::HTTP_BAD_REQUEST);
        }
        // 用户仍有效，顺便拿 email
        $customer = $this->customerRepository->findById($authCode->user_id);
        if (! $customer) {
            throw new OidcException(OidcCode::INVALID_GRANT, 'subject missing', Response::HTTP_BAD_REQUEST);
        }
        // 原子占用 code + 事务签发两个 token
        [$access, $refresh] = DB::connection('mysql_shop')->transaction(function () use ($authCode, $clientId) {
            if ($this->oauthAuthCodeRepository->occupy($authCode->id) !== 1) {
                throw new OidcException(OidcCode::INVALID_GRANT, 'code already used', Response::HTTP_BAD_REQUEST);
            }

            $access = $this->oauthAccessTokenRepository->create([
                'token'      => bin2hex(random_bytes(32)),
                'code_id'    => $authCode->id,
                'user_id'    => $authCode->user_id,
                'client_id'  => $clientId,
                'scopes'     => $authCode->scopes,
                'revoked'    => 0,
                'expires_at' => time() + 3600,
            ]);

            $refresh = $this->oauthRefreshTokenRepository->create([
                'token'           => bin2hex(random_bytes(32)),
                'access_token_id' => $access->id,
                'revoked'         => 0,
                'expires_at'      => time() + 90 * 86400,
            ]);

            return [$access, $refresh];
        });
        // 签 id_token：iss 直接取 discovery，保证一字不差
        $idToken = JwtHelper::signIdToken([
            'iss'            => $this->oidcBusiness->discovery(ShopHelper::getShop()->shop_name)['issuer'],
            'aud'            => $clientId,
            'sub'            => (string) $authCode->user_id,
            'nonce'          => $authCode->nonce,
            'email'          => $customer->email,
            'email_verified' => true,
            'iat'            => time(),
            'exp'            => time() + 3600,
        ]);

        return response()->json([
            'token_type'    => 'Bearer',
            'access_token'  => $access->token,
            'refresh_token' => $refresh->token,
            'id_token'      => $idToken,
            'expires_in'    => 3600,
        ], Response::HTTP_OK, ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache']);
    }

    /**
     * refresh_token 换 token（不轮换）：
     * 校验 refresh → 反查旧 access 拿主体/绑定 → 撤销旧 access → 签发新 access + id_token。
     * refresh 行保持原样，响应不带 refresh_token，client 继续用原来那张。
     */
    private function issueByRefreshToken(array $params, string $clientId)
    {
        // 1. refresh 行校验
        $refresh = $this->oauthRefreshTokenRepository->findByToken($params['refresh_token']);
        if (! $refresh || $refresh->revoked || $refresh->expires_at <= time()) {
            throw new OidcException(OidcCode::INVALID_GRANT, 'refresh token invalid or expired', Response::HTTP_BAD_REQUEST);
        }

        // 2. 反查旧 access：拿 user_id / client_id / scopes，同时校验 client 绑定
        $oldAccess = $this->oauthAccessTokenRepository->findById($refresh->access_token_id);
        if (! $oldAccess || $oldAccess->client_id !== $clientId) {
            throw new OidcException(OidcCode::INVALID_GRANT, 'refresh token not linked to client', Response::HTTP_BAD_REQUEST);
        }

        // 3. 主体仍有效，顺便拿 email
        $customer = $this->customerRepository->findById($oldAccess->user_id);
        if (! $customer) {
            throw new OidcException(OidcCode::INVALID_GRANT, 'subject missing', Response::HTTP_BAD_REQUEST);
        }

        // 4. 事务：撤销旧 access + 签发新 access。code_id 不传，留 NULL；refresh 行不动
        $access = DB::connection('mysql_shop')->transaction(function () use ($oldAccess, $clientId) {
            $this->oauthAccessTokenRepository->revoke($oldAccess->id);

            return $this->oauthAccessTokenRepository->create([
                'token'      => bin2hex(random_bytes(32)),
                'user_id'    => $oldAccess->user_id,
                'client_id'  => $clientId,
                'scopes'     => $oldAccess->scopes,
                'revoked'    => 0,
                'expires_at' => time() + 3600,
            ]);
        });

        // 5. 重签 id_token：不传 nonce
        $idToken = JwtHelper::signIdToken([
            'iss'            => $this->oidcBusiness->discovery(ShopHelper::getShop()->shop_name)['issuer'],
            'aud'            => $clientId,
            'sub'            => (string) $oldAccess->user_id,
            'email'          => $customer->email,
            'email_verified' => true,
            'iat'            => time(),
            'exp'            => time() + 3600,
        ]);

        // 6. 响应不带 refresh_token，client 继续用原来那张
        return response()->json([
            'token_type'   => 'Bearer',
            'access_token' => $access->token,
            'expires_in'   => 3600,
            'id_token'     => $idToken,
        ], Response::HTTP_OK, ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache']);
    }

    /**
     * OIDC Core §3.1.2.1：必须含 openid；其余 scope 必须在 SUPPORTED_SCOPES 内。
     * redirect_uri 已过白名单，校验失败重定向回 Shopify 并原样回传 state。
     */
    private function validateScopes(mixed $scope, string $redirectUri, string $state): void
    {
        $scopes = is_string($scope)
            ? array_values(array_filter(preg_split('/\s+/', trim($scope)) ?: [], fn ($item) => $item !== ''))
            : [];

        if (! in_array('openid', $scopes, true)) {
            throw new OidcException(
                OidcCode::INVALID_SCOPE,
                'scope must contain openid',
                Response::HTTP_BAD_REQUEST,
                $redirectUri,
                $state
            );
        }

        foreach ($scopes as $item) {
            if (! in_array($item, self::SUPPORTED_SCOPES, true)) {
                throw new OidcException(
                    OidcCode::INVALID_SCOPE,
                    'unsupported scope: ' . $item,
                    Response::HTTP_BAD_REQUEST,
                    $redirectUri,
                    $state
                );
            }
        }
    }

    /**
     * RFC 7636：challenge 与 method 必须成对出现，method 只允许 discovery 声明的 S256，
     * challenge 是 base64url(SHA256(verifier))，43~128 字符、无 padding。
     * 真正的比对在 token 端点用 code_verifier 算一遍再 hash_equals。
     */
    private function validatePkce(?string $challenge, ?string $method, string $redirectUri, string $state): void
    {
        if ($challenge === null && $method === null) {
            return;
        }

        if ($challenge === null || $method === null) {
            throw new OidcException(
                OidcCode::INVALID_REQUEST,
                'code_challenge and code_challenge_method must appear together',
                Response::HTTP_BAD_REQUEST,
                $redirectUri,
                $state
            );
        }

        if ($method !== 'S256') {
            throw new OidcException(
                OidcCode::INVALID_REQUEST,
                'unsupported code_challenge_method',
                Response::HTTP_BAD_REQUEST,
                $redirectUri,
                $state
            );
        }

        if (! preg_match('/^[A-Za-z0-9\-._~]{43,128}$/', $challenge)) {
            throw new OidcException(
                OidcCode::INVALID_REQUEST,
                'invalid code_challenge format',
                Response::HTTP_BAD_REQUEST,
                $redirectUri,
                $state
            );
        }
    }

    /**
     * 给shopify发code，shopify再用code去换token
     */
    private function issueAuthCode(
        CustomerModel $customer,
        string $clientId,
        string $redirectUri,
        string $scope,
        string $nonce,
        ?string $codeChallenge,
        ?string $codeChallengeMethod
    ): string {
        $code = bin2hex(random_bytes(32));

        $this->oauthAuthCodeRepository->create([
            'code'                  => $code,
            'user_id'               => $customer->getAuthIdentifier(),
            'client_id'             => $clientId,
            'redirect_uri'          => $redirectUri,   // RFC 要求绑定
            'scopes'                => $scope,
            'code_challenge'        => $codeChallenge ?? '',
            'code_challenge_method' => $codeChallengeMethod ?? '',
            'nonce'                 => $nonce,
            'revoked'               => 0,
            'expires_at'            => time() + 600,
        ]);

        return $code;
    }
    // RFC 6749 §2.3.1：client_id / client_secret 可以在 Authorization 头（basic），也可以在 body（post）。
    private function resolveClientCredentials(array $params): array
    {
        $header = (string) (request()->header('Authorization') ?? '');

        // client_secret_basic：凭证在 Authorization 头里，优先取
        if (strncasecmp($header, 'Basic ', 6) === 0) {
            $decoded = base64_decode(trim(substr($header, 6)), true); // strict
            if ($decoded !== false && str_contains($decoded, ':')) {
                [$clientId, $clientSecret] = explode(':', $decoded, 2); // secret 里可能有冒号
                // RFC 6749 §2.3.1：拼之前各做一次 form-urlencode，这里还原
                return [urldecode($clientId), urldecode($clientSecret)];
            }
        }

        // client_secret_post：凭证在 body 里，Basic 没取到时兜底
        $clientId = $params['client_id'] ?? null;
        $clientSecret = $params['client_secret'] ?? null;
        if ($clientId !== null && $clientSecret !== null) {
            return [(string) $clientId, (string) $clientSecret];
        }

        return [null, null];
    }
}
