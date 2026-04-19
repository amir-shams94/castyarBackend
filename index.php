<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// cPanel / Apache / LiteSpeed / CGI: هدر Authorization گاهی به $_SERVER نمی‌رسد؛ بدون آن Sanctum 401 می‌دهد.
if (empty($_SERVER['HTTP_AUTHORIZATION'])) {
    foreach (['REDIRECT_HTTP_AUTHORIZATION', 'Authorization', 'HTTP_X_AUTHORIZATION'] as $k) {
        if (! empty($_SERVER[$k]) && is_string($_SERVER[$k])) {
            $_SERVER['HTTP_AUTHORIZATION'] = $_SERVER[$k];
            break;
        }
    }
}
if (empty($_SERVER['HTTP_AUTHORIZATION']) && function_exists('getallheaders')) {
    foreach (getallheaders() ?: [] as $name => $value) {
        if (strtolower((string) $name) === 'authorization' && is_string($value) && $value !== '') {
            $_SERVER['HTTP_AUTHORIZATION'] = $value;
            break;
        }
    }
}
if (empty($_SERVER['HTTP_AUTHORIZATION']) && function_exists('apache_request_headers')) {
    $headers = apache_request_headers();
    if (is_array($headers)) {
        $auth = $headers['Authorization'] ?? $headers['authorization'] ?? null;
        if (is_string($auth) && $auth !== '') {
            $_SERVER['HTTP_AUTHORIZATION'] = $auth;
        }
    }
}

if (file_exists($main = __DIR__.'/vendor/autoload.php')) {
    require $main;
} else {
    header('HTTP/1.1 503 Service Unavailable');
    echo 'Composer dependencies not installed. Run: composer install';
    exit(1);
}

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$response = $kernel->handle(
    $request = Request::capture()
)->send();

$kernel->terminate($request, $response);
