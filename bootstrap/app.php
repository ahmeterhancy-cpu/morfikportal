<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Ops uç noktası: web grubu dışında (oturum/CSRF yok), kendi koruması var.
            Route::middleware('ops')->group(base_path('routes/ops.php'));
            // Yönetim paneli (kendi ara katmanları dosyada)
            Route::group([], base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'ops' => \App\Http\Middleware\VerifyOpsAccess::class,
            'feature' => \App\Http\Middleware\EnsureFeatureEnabled::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        ]);

        // Kayıt/parola sıfırlama istek sınırı
        $middleware->web(append: [\App\Http\Middleware\ThrottleAuthEndpoints::class]);

        // Güvenlik başlıkları (tüm yanıtlar)
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // Cloudflare/proxy arkasında gerçek istemci IP'si (ops IP izni, ödeme user_ip)
        $middleware->replace(\Illuminate\Http\Middleware\TrustProxies::class, \App\Http\Middleware\TrustConfiguredProxies::class);

        // Çerez onayı ve sepet kimliği (rastgele UUID) tarayıcıda okunur/yazılır (şifrelenmez)
        $middleware->encryptCookies(except: ['mp_consent', 'mp_cart', 'laravel_maintenance']);

        // Ödeme bildirimi sağlayıcı sunucusundan gelir; imza ile doğrulanır (docs/06).
        $middleware->validateCsrfTokens(except: ['odeme/bildirim']);

        // Bakım modunda da erişilebilir olmalı: ops (aksi hâlde `down` sonrası `up`
        // çağrılamaz), ödeme bildirimi (bakım sırasında gelen ödeme kaybolmasın) ve
        // yönetim paneli + giriş (yönetici bakımı panelden kapatabilsin; rol denetimi rotada).
        $middleware->preventRequestsDuringMaintenance(except: [
            '_ops/*',
            'odeme/bildirim',
            'yonetim', 'yonetim/*',
            'giris', 'cikis', 'sifremi-unuttum', 'sifre-sifirla', 'sifre-sifirla/*',
            'livewire*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', '_ops/*') || $request->expectsJson(),
        );
    })->create();

// Yöntem B (public_html ayrı): paket betiği bootstrap/public_path.php üretir.
// Hem web hem CLI (cron) aynı public yolunu kullansın diye burada ayarlanır.
if (is_file(__DIR__.'/public_path.php')) {
    $publicPath = realpath(__DIR__.'/'.require __DIR__.'/public_path.php');

    if ($publicPath !== false) {
        $app->usePublicPath($publicPath);
    }
}

return $app;
