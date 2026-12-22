<?php

namespace App\Services\Maintenance;

use App\Enums\AppointmentStatus;
use App\Enums\OrderStatus;
use App\Models\Appointment;
use App\Models\Order;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Services\Events\WaitlistService;
use App\Services\Messaging\Notifier;
use Illuminate\Support\Facades\Cache;

/**
 * Zamanlanmış görevler. Paylaşımlı hostingde `Schedule::command()` (alt süreç) yerine süreç içi çağrılar kullanılır.
 * Her görev idempotent'tir: tekrar çalışsa çift bildirim/çift işlem üretmez.
 */
class ScheduledTasks
{
    /** Cron'un çalıştığını health ucuna bildirir. */
    public function heartbeat(): void
    {
        Cache::put('scheduler.last_run', now()->toIso8601String(), now()->addDay());
    }

    /**
     * Süresi geçen bekleyen/başarısız siparişleri iptal eder (kart 30 dk, havale 3 gün). Tek tek güncellenir ki
     * iptal olayı ayrılan fiziksel ürün stoğunu geri versin. @return int iptal sayısı
     */
    public function cancelExpiredOrders(): int
    {
        $n = 0;
        // Başarısız kart ödemesi de süre dolunca iptal edilir (yoksa ayrılan stok bekler)
        Order::whereIn('status', [OrderStatus::Pending->value, OrderStatus::Failed->value])->whereNotNull('expires_at')->where('expires_at', '<', now())
            ->each(function (Order $order) use (&$n) {
                $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);
                $n++;
            });

        return $n;
    }

    public function expireWaitlistOffers(): int
    {
        return app(WaitlistService::class)->expireOffers();
    }

    /** Önümüzdeki `appointments.reminder_hours` saat içindeki randevulara bir kez hatırlatma. */
    public function sendAppointmentReminders(): int
    {
        $hours = (int) setting('appointments.reminder_hours', 24);
        $due = Appointment::where('status', AppointmentStatus::Scheduled->value)->whereNull('reminded_at')
            ->whereBetween('starts_at', [now(), now()->addHours($hours)])->get();

        foreach ($due as $a) {
            $a->forceFill(['reminded_at' => now()])->saveQuietly(); // önce işaretle: kuyruk hatası çift gönderime yol açmasın
            app(Notifier::class)->appointmentReminder($a);
        }

        return $due->count();
    }

    /** Başlamasına 24 saat kalan etkinlik oturumlarının biletlilerine bir kez hatırlatma. */
    public function sendEventReminders(): int
    {
        $due = Ticket::with('session')->where('status', 'valid')->whereNull('reminded_at')
            ->whereHas('session', fn ($s) => $s->where('status', 'scheduled')->whereBetween('starts_at', [now(), now()->addHours(24)]))->get();

        foreach ($due as $t) {
            $t->forceFill(['reminded_at' => now()])->saveQuietly();
            app(Notifier::class)->eventReminder($t);
        }

        return $due->count();
    }

    /** Biten abonelikleri kapatır ve haber verir; 3 gün kala hatırlatır. @return array{expired: int, expiring: int} */
    public function processSubscriptions(): array
    {
        $expired = Subscription::with(['user', 'plan'])->where('status', 'active')->where('ends_at', '<=', now())->get();
        foreach ($expired as $s) {
            $s->update(['status' => 'expired']);
            // Yenileme aboneliği varsa (aynı plan, hâlâ geçerli) "bitti" e-postası gönderme
            $renewed = Subscription::where('user_id', $s->user_id)->where('subscription_plan_id', $s->subscription_plan_id)->where('id', '!=', $s->id)->where('ends_at', '>', now())->exists();
            if (! $renewed) {
                app(Notifier::class)->subscriptionExpired($s);
            }
        }

        $expiring = Subscription::with(['user', 'plan'])->where('status', 'active')->whereNull('cancelled_at')->whereNull('reminded_at')
            ->whereBetween('ends_at', [now(), now()->addDays(3)])->get();
        foreach ($expiring as $s) {
            $s->forceFill(['reminded_at' => now()])->saveQuietly();
            app(Notifier::class)->subscriptionExpiring($s);
        }

        return ['expired' => $expired->count(), 'expiring' => $expiring->count()];
    }

    public function backup(): ?string
    {
        return app(BackupService::class)->run();
    }
}
