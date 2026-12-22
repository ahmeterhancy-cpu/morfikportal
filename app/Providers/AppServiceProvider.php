<?php

namespace App\Providers;

use App\Services\Texts\OverridingLoader;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);

        // WhatsApp sürücüsü: bulut API (WHATSAPP_DRIVER=cloud) veya günlük (log)
        $this->app->bind(\App\Contracts\MessagingChannel::class, fn () => config('morfik.messaging.whatsapp_driver') === 'cloud'
            ? new \App\Services\Messaging\WhatsAppCloudChannel
            : new \App\Services\Messaging\LogMessagingChannel);

        // Ödeme sürücüsü: canlı Tiko, yerel/test sahte (docs/06)
        $this->app->bind(\App\Contracts\PaymentGateway::class, fn ($app) => config('morfik.payment.driver') === 'tiko'
            ? $app->make(\App\Services\Payment\TikoGateway::class)
            : $app->make(\App\Services\Payment\FakeGateway::class));

        // Site Metinleri: __() çağrılarına yöneticinin değiştirdiği metinler eklenir
        $this->app->extend('translation.loader', fn ($loader) => new OverridingLoader($loader));
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        // N+1 sorguları geliştirme ve testte hata verir (canlıda sessiz)
        \Illuminate\Database\Eloquent\Model::preventLazyLoading(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Polimorfik satın alınabilirler: tabloda sınıf adı yerine kısa takma ad
        Relation::morphMap([
            'course_session' => \App\Models\CourseSession::class,
            'consulting_package' => \App\Models\ConsultingPackage::class,
            'subscription_plan' => \App\Models\SubscriptionPlan::class,
            'course' => \App\Models\Course::class,
            'product' => \App\Models\Product::class,
        ]);

        // Fiziksel ürün stoğu: sipariş iptal edilince ayrılan stok geri döner
        \App\Models\Order::updated(function (\App\Models\Order $order) {
            if ($order->wasChanged('status') && $order->status === \App\Enums\OrderStatus::Cancelled) {
                app(\App\Services\Shop\Stock::class)->release($order);
            }
        });

        // Olay → bildirim (hepsi kuyruğa alınır)
        $notify = fn (string $method) => fn ($event) => app(\App\Services\Messaging\Notifier::class)->{$method}(...array_values(get_object_vars($event)));
        Event::listen(\App\Events\OrderPaid::class, $notify('orderPaid'));
        Event::listen(\App\Events\OrderPlaced::class, fn ($e) => $e->order->payment_method?->value === 'bank_transfer' ? app(\App\Services\Messaging\Notifier::class)->bankInstructions($e->order) : null);
        Event::listen(\App\Events\WaitlistOffered::class, $notify('waitlistOffer'));
        Event::listen(\App\Events\AppointmentBooked::class, $notify('appointmentBooked'));
        Event::listen(\App\Events\CertificateIssued::class, $notify('certificateIssued'));

        // Her bildirimi (e-posta/WhatsApp) notification_logs'a yaz
        Event::listen(\Illuminate\Notifications\Events\NotificationSent::class, fn ($e) => $this->logNotification($e->notification, $e->channel, $e->notifiable, 'sent'));
        Event::listen(\Illuminate\Notifications\Events\NotificationFailed::class, fn ($e) => $this->logNotification($e->notification, $e->channel, $e->notifiable, 'failed', (string) ($e->data['exception'] ?? '')));

        // Girişte / kayıtta ziyaretçi sepetini kullanıcıya taşı
        $merge = function ($event) {
            if ($event->user instanceof \App\Models\User) {
                app(\App\Services\Cart\CartManager::class)->mergeGuestCartInto($event->user, request()->cookie(\App\Services\Cart\CartManager::COOKIE));
            }
        };
        Event::listen(\Illuminate\Auth\Events\Login::class, $merge);
        Event::listen(\Illuminate\Auth\Events\Registered::class, $merge);

        // Header'daki sepet sayacı
        View::composer('components.layouts.site', function ($view) {
            try {
                $view->with('cartCount', app(\App\Services\Cart\CartManager::class)->count());
            } catch (\Throwable) {
                $view->with('cartCount', 0);
            }
        });

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }

    private function logNotification(object $notification, string $channel, object $notifiable, string $status, ?string $error = null): void
    {
        try {
            \App\Models\NotificationLog::create([
                'channel' => str_contains($channel, 'WhatsApp') ? 'whatsapp' : $channel,
                'recipient' => $notifiable->email ?? ($notifiable->routes['mail'] ?? 'bilinmiyor'),
                'template' => $notification->template ?? class_basename($notification),
                'status' => $status, 'error' => $error ?: null,
            ]);
        } catch (\Throwable) {
            // günlük yazılamasa da bildirim akışı bozulmaz
        }
    }
}
