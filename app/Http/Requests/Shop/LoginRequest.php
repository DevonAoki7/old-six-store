<?php

namespace App\Http\Requests\Shop;

use App\Constants\LoginTypes;
use App\Http\Requests\BaseRequest;

class LoginRequest extends BaseRequest
{
    public function rules()
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'min:4'],
            'state' => ['required', 'string'],
            'type' => ['required', 'string', 'in:' . implode(',', LoginTypes::all())],
            'is_email_subscribed' => ['nullable', 'boolean'],
        ];
    }
}
