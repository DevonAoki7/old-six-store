<?php

namespace App\Constants;

final class LoginTypes
{
    public const OTC = 'otc';
    public const PASSWORD = 'password';
    public const TOKEN = 'token';
    public const GOOGLE = 'google';
    public const APPLE = 'apple';

    /**
     * FormRequest 的 in: 规则用：'in:' . implode(',', LoginTypes::all())
     * 只列已实现的类型，接一种加一种，避免放过 Business 处理不了的 type。
     */
    public static function all(): array
    {
        return [
            self::OTC,
        ];
    }
}
