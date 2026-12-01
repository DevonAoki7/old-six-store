<?php

namespace App\Http\Controllers\Shop;

use Illuminate\Routing\Controller;
use App\Http\Requests\Shop\LoginRequest;
use App\Business\Shop\CustomerBusiness;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /**
     * @var CustomerBusiness
     */
    private $customerBusiness;

    /**
     * CustomerController constructor.
     * @param CustomerBusiness $customerBusiness
     */
    public function __construct(CustomerBusiness $customerBusiness)
    {
        $this->customerBusiness = $customerBusiness;
    }

    /**
     * 登录
     *
     * @param LoginRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(LoginRequest $request)
    {
        $params = $request->validated();
        $params['shop'] = $request->route('shop');
        return $this->customerBusiness->login($params);
    }

    /**
     * 检查邮箱是否已注册
     */
    public function checkEmail(Request $request)
    {
        return response()->json(['email' => '']);
    }
}
