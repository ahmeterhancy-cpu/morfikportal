<?php

namespace App\Services\Site;

use App\Models\User;
use Illuminate\Foundation\Http\MaintenanceModeBypassCookie;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Yönetimden bakım modunu aç/kapat. `php artisan down/up` ile aynı dosyayı
 * (storage/framework/down) kullanır; ops uç noktası ve cPanel'den silme de çalışmaya devam eder.
 * Bakımda yönetim paneli ve giriş sayfaları açık kalır (bootstrap/app.php `except`);
 * yönetici siteyi gezebilsin diye ona bakım atlama çerezi verilir.
 */
class MaintenanceSwitch
{
    public function isOn(): bool
    {
        return app()->isDownForMaintenance();
    }

    /** @return array{since: ?int, by: ?string} */
    public function info(): array
    {
        $data = $this->isOn() ? app()->maintenanceMode()->data() : [];

        return ['since' => $data['time'] ?? null, 'by' => $data['by'] ?? null];
    }

    public function enable(User $by): void
    {
        if ($this->isOn()) {
            return;
        }

        // Ops gizli adresi (.env OPS_MAINTENANCE_SECRET) doluysa onu koru; yoksa rastgele.
        $secret = filled(config('morfik.ops.maintenance_secret')) ? (string) config('morfik.ops.maintenance_secret') : Str::random(40);
        Artisan::call('down', ['--retry' => 60, '--secret' => $secret]);

        // Kimin açtığını dosyaya ekle (yalnız bilgi amaçlı).
        $mode = app()->maintenanceMode();
        $mode->activate(['by' => $by->name] + $mode->data());

        Log::info('Bakım modu açıldı', ['user_id' => $by->id]);
    }

    public function disable(User $by): void
    {
        if (! $this->isOn()) {
            return;
        }

        Artisan::call('up');
        Log::info('Bakım modu kapatıldı', ['user_id' => $by->id]);
    }

    /** Bakım açıksa ve kullanıcı yöneticiyse siteyi gezebilmesi için atlama çerezi. */
    public function bypassCookieFor(?User $user): ?Cookie
    {
        if (! $user || ! $this->isOn() || ! $user->hasRole('yonetici')) {
            return null;
        }

        $secret = app()->maintenanceMode()->data()['secret'] ?? null;

        return $secret ? MaintenanceModeBypassCookie::create($secret) : null;
    }
}
