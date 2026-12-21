<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies;

/**
 * Cloudflare/proxy arkasında gerçek istemci IP'si (ödeme user_ip, ops IP izni).
 * Liste config('morfik.trusted_proxies') → .env TRUSTED_PROXIES (virgülle; boş = hiçbiri).
 * config:cache sonrası da çalışsın diye config'den okunur. "*" kullanmayın: X-Forwarded-For
 * taklidiyle ops IP iznini aşmak mümkün olur.
 */
class TrustConfiguredProxies extends TrustProxies
{
    protected function proxies()
    {
        $list = array_values(array_filter(array_map('trim', explode(',', (string) config('morfik.trusted_proxies')))));

        return $list ?: null;
    }
}
