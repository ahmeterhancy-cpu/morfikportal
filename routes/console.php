<?php

use App\Services\Maintenance\ScheduledTasks;
use Illuminate\Support\Facades\Schedule;

/*
| Zamanlanmış görevler. cPanel cron: her dakika `php artisan schedule:run` (docs/08).
| Paylaşımlı hostingde alt süreç (proc_open) kapalı olabileceğinden yalnız Schedule::call() kullanılır.
*/
$tasks = fn () => app(ScheduledTasks::class);

Schedule::call(fn () => $tasks()->heartbeat())->everyMinute()->evenInMaintenanceMode()->name('heartbeat');
Schedule::call(fn () => $tasks()->cancelExpiredOrders())->everyFiveMinutes()->name('siparis-sureleri')->withoutOverlapping();
Schedule::call(fn () => $tasks()->expireWaitlistOffers())->everyFiveMinutes()->name('bekleme-teklifleri')->withoutOverlapping();
Schedule::call(fn () => $tasks()->sendAppointmentReminders())->everyFifteenMinutes()->name('randevu-hatirlatma')->withoutOverlapping();
Schedule::call(fn () => $tasks()->sendEventReminders())->hourly()->name('etkinlik-hatirlatma')->withoutOverlapping();
Schedule::call(fn () => $tasks()->processSubscriptions())->hourly()->name('abonelikler')->withoutOverlapping();
Schedule::call(fn () => $tasks()->backup())->weeklyOn(0, '03:30')->name('veritabani-yedegi')->withoutOverlapping();
Schedule::call(fn () => app(\App\Actions\Earnings\DistributePool::class)->handle())->dailyAt('04:10')->name('abonelik-havuzu')->withoutOverlapping();
