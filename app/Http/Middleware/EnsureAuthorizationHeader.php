<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * روی برخی وب‌سرورها (LiteSpeed، CGI، برخی تنظیمات cPanel) هدر Authorization به $_SERVER / Request نمی‌رسد و Sanctum 401 می‌دهد.
 * این میان‌افزار مقدار را از منابع جایگزین روی درخواست Laravel می‌گذارد.
 */
class EnsureAuthorizationHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->bearerToken()) {
            return $next($request);
        }

        $raw = $this->findRawAuthorization($request);
        if ($raw !== null && $raw !== '') {
            $request->headers->set('Authorization', $raw);
        }

        return $next($request);
    }

    private function findRawAuthorization(Request $request): ?string
    {
        $keys = [
            'HTTP_AUTHORIZATION',
            'REDIRECT_HTTP_AUTHORIZATION',
            'Authorization',
            'HTTP_X_AUTHORIZATION',
        ];
        foreach ($keys as $key) {
            if (! empty($_SERVER[$key]) && is_string($_SERVER[$key])) {
                return $this->normalizeBearer($_SERVER[$key]);
            }
        }

        if (function_exists('getallheaders')) {
            foreach (getallheaders() ?: [] as $name => $value) {
                $n = strtolower((string) $name);
                if ($n === 'authorization' && is_string($value) && $value !== '') {
                    return $this->normalizeBearer($value);
                }
                if ($n === 'x-authorization' && is_string($value) && $value !== '') {
                    return $this->normalizeBearer($value);
                }
                if ($n === 'x-bearer-token' && is_string($value) && $value !== '') {
                    return $this->normalizeBearer($value);
                }
            }
        }

        if (function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            if (is_array($headers)) {
                foreach ($headers as $name => $value) {
                    if (! is_string($value) || $value === '') {
                        continue;
                    }
                    $n = strtolower((string) $name);
                    if ($n === 'authorization') {
                        return $this->normalizeBearer($value);
                    }
                    if ($n === 'x-authorization') {
                        return $this->normalizeBearer($value);
                    }
                    if ($n === 'x-bearer-token') {
                        return $this->normalizeBearer($value);
                    }
                }
            }
        }

        foreach (['X-Authorization', 'x-authorization'] as $h) {
            $v = $request->header($h);
            if (is_string($v) && $v !== '') {
                return $this->normalizeBearer($v);
            }
        }

        $xBearer = $request->header('X-Bearer-Token');
        if (is_string($xBearer) && $xBearer !== '') {
            return $this->normalizeBearer($xBearer);
        }

        return null;
    }

    private function normalizeBearer(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (! str_starts_with($value, 'Bearer ')) {
            return 'Bearer '.$value;
        }

        return $value;
    }
}
