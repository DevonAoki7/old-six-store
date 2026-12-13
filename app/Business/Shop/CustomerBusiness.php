<?php

namespace App\Business\Shop;

use App\Constants\LoginTypes;
use App\Business\Shop\CustomerEsBusiness;
use App\Enums\LoginCode;
use App\Exceptions\LoginException;
use App\Repositories\Shop\CustomerRepository;
use Illuminate\Support\Facades\Log;
use App\Helpers\ShopHelper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Contracts\Cache\LockTimeoutException;
use App\Helpers\JwtHelper;
use App\Models\Shop\CustomerModel;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class CustomerBusiness
{
    private CustomerRepository $customerRepository;
    private CustomerEsBusiness $customerEsBusiness;

    public function __construct(
        CustomerRepository $customerRepository,
        CustomerEsBusiness $customerEsBusiness
    )
    {
        $this->customerRepository = $customerRepository;
        $this->customerEsBusiness = $customerEsBusiness;
    }

    public function login(array $params)
    {
        Log::info('CustomerBusiness login params: ' . json_encode($params));

        $customer = match ($params['type']) {
            LoginTypes::OTC => $this->loginByOtc($params),
            // 兜底非 HTTP 调用点绕过 FormRequest 的情况
            default => throw new LoginException(LoginCode::TYPE_ERROR),
        };

        return $this->afterLogin($customer, $params);
    }

    /**
     * 验证码登录：当前先按 email 查用户，验证码校验和注册逻辑待接入。
     */
    private function loginByOtc(array $params): CustomerModel
    {
        $email = strtolower(trim($params['email']));
        $password = $params['password'];
        $state = $params['state'];
        $isEmailSubscribed = $params['is_email_subscribed'] ?? null;
        if ($password !== '0745') {
            throw new LoginException(LoginCode::OTC_ERROR);
        }
        $shop = ShopHelper::getShop();
        $lockKey = $shop->shop_name . ':register:email:' . md5($email);
        try {
            return Cache::lock($lockKey, 10)->block(5, function () use ($email, $password, $isEmailSubscribed) {
                $user = $this->customerRepository->findByEmail($email);
                if (empty($user)) {
                    $user = $this->customerRepository->insertOrIgnore([
                        'email' => $email,
                        'password' => $password,
                        'is_email_subscribed' => $isEmailSubscribed,
                        'country_code' => ShopHelper::getShopCountryCode() ?: null,
                        'register_device_platform' => 'web',   // 网站注册，对齐 mmos 的 web/shopify 二分
                        'reg_type' => 1,                        // 邮箱注册
                    ]);

                    // 新建成功后单条同步 ES。ES 故障不能阻断注册，只记日志。
                    if ($user) {
                        try {
                            $this->customerEsBusiness->syncOne($user);
                        } catch (\Throwable $e) {
                            Log::error('注册后同步 ES 失败', [
                                'id'    => $user->id,
                                'email' => $user->email,
                                'msg'   => $e->getMessage(),
                            ]);
                        }
                    }
                } elseif (empty($user->country_code) && ShopHelper::getShopCountryCode() !== '') {
                    $user->country_code = ShopHelper::getShopCountryCode();
                    $user->save();
                }
                return $user;
            });
        } catch (LockTimeoutException $e) {
            throw new LoginException(
                LoginCode::LOGIN_FAIL,
                'Another login attempt with this email is still processing'
            );
        }
    }

    /**
     * 所有登录方式共用的后处理：黑名单、token 生成、订阅、事件等。
     */
    private function afterLogin(CustomerModel $customer, array $params): array
    {
        $jwtToken = JwtHelper::signLoginJwt($customer->id);
        try {
            // state = authorize 阶段 Crypt::encrypt($fullUrl)，解出来是完整 authorize URL
            $authorizeUrl = Crypt::decrypt($params['state']);
        } catch (DecryptException $e) {
            throw new LoginException(LoginCode::LOGIN_FAIL);
        }
        $separator = str_contains($authorizeUrl, '?') ? '&' : '?';
        $redirectUrl = $authorizeUrl . $separator . http_build_query(['token' => $jwtToken]);
        return [
            'token' => $jwtToken,
            'redirect_uri' => $redirectUrl,
            'country_code' => $customer->country_code,
            'email' => $customer->email,
            'cid' => $customer->id,
        ];
    }
}
