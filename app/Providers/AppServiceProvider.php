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

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Polimorfik satın alınabilirler: tabloda sınıf adı yerine kısa takma ad
        Relation::morphMap([
            'course_session' => \App\Models\CourseSession::class,
            'consulting_package' => \App\Models\ConsultingPackage::class,
            'subscription_plan' => \App\Models\SubscriptionPlan::class,
            'course' => \App\Models\Course::class,
        ]);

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
}
