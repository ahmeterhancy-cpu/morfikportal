<?php

namespace App\Providers;

use App\Services\Texts\OverridingLoader;
use App\Support\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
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

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
