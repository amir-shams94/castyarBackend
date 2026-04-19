<?php

return [
    'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', sprintf(
        '%s%s',
        'localhost,localhost:3000,127.0.0.1,127.0.0.1:8000,::1',
        env('FRONTEND_URL') ? ','.parse_url(env('FRONTEND_URL'), PHP_URL_HOST) : ''
    ))),
    // خالی: فقط احراز با Bearer (Personal Access Token). با ['web'] ابتدا سشن چک می‌شود و برای API جدا از فرانت گاهی تداخل ایجاد می‌کند.
    'guard' => [],
    'expiration' => null,
    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),
];
