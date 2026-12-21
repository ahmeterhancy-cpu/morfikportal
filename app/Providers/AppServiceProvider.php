<?php

namespace App\Providers;

use App\Services\Texts\OverridingLoader;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);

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

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
