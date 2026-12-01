<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*', 'openapi/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'http://localhost:5173',
        'https://dev.shopdev.com',
    ],

    // ngrok 免费域名每次启动都会变，用正则匹配，避免每次改配置
    'allowed_origins_patterns' => [
        '~^https://[a-z0-9-]+\.ngrok-free\.dev$~i',
    ],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // 前端 fetch 带 credentials: 'include'，ACAO 不能是 '*'，必须回显具体 Origin
    'supports_credentials' => true,

];
