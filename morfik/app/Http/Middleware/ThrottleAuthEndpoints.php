<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/** Kayıt ve parola sıfırlama uçlarında IP başına dakikada 6 POST (spam ve e-posta bombardımanı koruması). Giriş zaten Fortify sınırlayıcısında. */
class ThrottleAuthEndpoints
{
    private const PATHS = ['kayit', 'sifremi-unuttum', 'sifre-sifirla'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('POST') && $request->is(self::PATHS)) {
            $key = 'auth-endpoints:'.$request->ip();
            if (RateLimiter::tooManyAttempts($key, 6)) {
                abort(429, __('Çok fazla istek. Lütfen bir dakika sonra tekrar deneyin.'));
            }
            RateLimiter::hit($key, 60);
        }

        return $next($request);
    }
}
