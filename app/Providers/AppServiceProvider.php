<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Sanctum::getAccessTokenFromRequestUsing(function ($request) {
            $raw = $request->bearerToken();
            if (is_string($raw) && $raw !== '') {
                return trim($raw);
            }

            foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION', 'Authorization'] as $key) {
                if (empty($_SERVER[$key]) || ! is_string($_SERVER[$key])) {
                    continue;
                }
                if (preg_match('/Bearer\s+(\S+)/i', $_SERVER[$key], $m)) {
                    return trim($m[1]);
                }
            }

            return '';
        });
    }
}
