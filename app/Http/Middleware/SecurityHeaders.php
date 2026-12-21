<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Güvenlik başlıkları (docs/02 › Güvenlik). CSP, Alpine/Livewire için 'unsafe-eval' ve satır içi betik izni
 * taşır (üçüncü taraf betik ve çerçeve alan adları ise liste ile sınırlıdır). Tiko ödeme sayfası alan adı
 * CSP_EXTRA_FRAME / CSP_EXTRA_FORM ile (docs/06) eklenir. `npm run dev` çalışırken (public/hot) CSP kapalıdır.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(self)',
            'Cross-Origin-Opener-Policy' => 'same-origin-allow-popups',
        ];

        if (config('morfik.csp.enabled') && ! is_file(public_path('hot'))) {
            $headers['Content-Security-Policy'] = $this->policy();
        }
        if (app()->isProduction() && $request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    private function policy(): string
    {
        $extraFrame = implode(' ', (array) config('morfik.csp.frame_src', []));
        $extraForm = implode(' ', (array) config('morfik.csp.form_action', []));

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://www.googletagmanager.com https://connect.facebook.net",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: https:",
            "font-src 'self' data:",
            "connect-src 'self' https://www.google-analytics.com https://*.google-analytics.com https://www.googletagmanager.com https://www.facebook.com",
            trim('frame-src https://www.youtube-nocookie.com https://player.vimeo.com https://iframe.mediadelivery.net '.$extraFrame),
            "object-src 'none'",
            "base-uri 'self'",
            trim("form-action 'self' ".$extraForm),
            "frame-ancestors 'self'",
        ]);
    }
}
