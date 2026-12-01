<?php

namespace App\Enums;

/**
 * 登录模块错误码 42100-42199
 * 与 CommonCode 的 42xxx 公共段分开，按号段定位归属模块。
 */
final class LoginCode
{
    public const TYPE_ERROR = 42100;
    public const EMAIL_ERROR = 42101;
    public const PASSWORD_ERROR = 42102;
    public const OTC_ERROR = 42103;
    public const VERIFICATION_CODE_NOT_EXIST = 42104;
    public const VERIFICATION_CODE_ERROR = 42105;
    public const BLACKLIST_NOT_LOGIN = 42106;
    public const LOGIN_FAIL = 42107;

    public static function getDescription(int $code): string
    {
        return self::descriptions()[$code] ?? '';
    }

    public static function descriptions(): array
    {
        return [
            // EMAIL_ERROR / PASSWORD_ERROR 对外同一句，防止枚举邮箱是否注册
            self::EMAIL_ERROR => 'Email or Password are incorrect.',
            self::PASSWORD_ERROR => 'Email or Password are incorrect.',
            self::TYPE_ERROR => 'Unsupported login type',
            self::OTC_ERROR => 'One time code error',
            self::VERIFICATION_CODE_NOT_EXIST => 'Verification code error',
            self::VERIFICATION_CODE_ERROR => 'Verification code error',
            self::BLACKLIST_NOT_LOGIN => 'Account access restricted. Please contact support.',
            self::LOGIN_FAIL => 'Login failed',
        ];
    }
}
