<?php

$frontendUrl = env('FRONTEND_URL', '');
$envOrigins = $frontendUrl !== ''
    ? array_map('trim', explode(',', $frontendUrl))
    : [];

$allowedOrigins = array_values(array_unique(array_filter(array_merge(
    $envOrigins,
    [
        'http://app.castyar.ir',
        'https://app.castyar.ir',
        'http://api.castyar.ir',
        'https://api.castyar.ir',
        'http://localhost:3000',
        'http://127.0.0.1:3000',
    ]
))));

return [
    'paths' => ['api/*', 'api/v1/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => $allowedOrigins,
    'allowed_origins_patterns' => [
        '/^https?:\/\/localhost(:\d+)?$/',
        '/^https?:\/\/127\.0\.0\.1(:\d+)?$/',
    ],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 86400,
    'supports_credentials' => true,
];
