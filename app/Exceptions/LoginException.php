<?php

namespace App\Exceptions;

use App\Enums\LoginCode;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * 登录业务异常：只传码，文案从 LoginCode 取。
 * 业务失败走 HTTP 200，靠 body 的 code 区分（与 mmos 的 OpenapiException 一致）。
 */
class LoginException extends CommonException
{
    public function __construct(
        int $code,
        string $message = '',
        int $statusCode = Response::HTTP_OK,
        mixed $data = null,
        ?Throwable $previous = null,
        array $headers = []
    ) {
        $message = $message !== '' ? $message : LoginCode::getDescription($code);

        parent::__construct($code, $message, $statusCode, $data, $previous, $headers);
    }
}
