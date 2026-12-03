<?php

namespace App\Helpers;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtHelper
{
    public const ISSUER = 'old-six-store';
    public static function signLoginJwt(int $userId): string
    {
        $now = time();

        $payload = [
            'iss' => self::ISSUER, // 签发者
            'sub' => $userId, // 用户 ID
            'iat' => $now, // 签发时间
            'exp' => $now + config('jwt.login_ttl'), // 过期时间
        ];
        return JWT::encode($payload, (string) config('jwt.login_secret'), 'HS256');
    }

    public static function decodeJwt(string $token): object|bool
    {
        try {
            $decoded = JWT::decode($token, new Key((string) config('jwt.login_secret'), 'HS256'));
            if (($decoded->iss ?? null) !== self::ISSUER) {
                return false;
            }
            return $decoded;
        } catch (\Exception $e) {
            return false;
        }
    }

    public static function signIdToken(array $claims): string
    {
        $privateKey = file_get_contents(app_path('Ssl/Oidc/oidc-private.pem'));
        return JWT::encode($claims, $privateKey, 'RS256', 'oidc-rs256-2026-11');
    }
}