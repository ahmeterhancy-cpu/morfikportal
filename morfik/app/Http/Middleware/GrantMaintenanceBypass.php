<?php

namespace App\Http\Middleware;

use App\Services\Site\MaintenanceSwitch;
use Closure;
use Illuminate\Foundation\Http\MaintenanceModeBypassCookie;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Bakım açıkken yönetim panelini açan yöneticiye site geneli atlama çerezi verir. */
class GrantMaintenanceBypass
{
    public function __construct(private MaintenanceSwitch $maintenance) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $cookie = $this->maintenance->bypassCookieFor($request->user());
        if ($cookie) {
            $secret = app()->maintenanceMode()->data()['secret'] ?? '';
            if (! MaintenanceModeBypassCookie::isValid((string) $request->cookie('laravel_maintenance'), $secret)) {
                $response->headers->setCookie($cookie);
            }
        }

        return $response;
    }
}
