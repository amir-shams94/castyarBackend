<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // قبل از auth:sanctum تا Bearer روی LiteSpeed/cPanel از دست نرود
        $middleware->prependToGroup('api', \App\Http\Middleware\EnsureAuthorizationHeader::class);
        // statefulApi() غیرفعال: فرانت روی origin جدا (مثلاً :3000) است و از Bearer token استفاده می‌کنیم؛ در غیر این صورت CSRF برای login/register خطا می‌دهد.
        // $middleware->statefulApi();
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
            'permission' => \App\Http\Middleware\EnsureUserHasPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
