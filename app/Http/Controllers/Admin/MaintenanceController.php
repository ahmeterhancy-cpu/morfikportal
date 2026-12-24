<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Site\MaintenanceSwitch;
use Illuminate\Http\Request;

/** Yönetim › Ayarlar › Bakım modu (yalnız yönetici). */
class MaintenanceController extends Controller
{
    public function update(Request $request, MaintenanceSwitch $maintenance)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
        $on = $request->validate(['enabled' => ['required', 'boolean']])['enabled'];

        if ($on) {
            $maintenance->enable($request->user());
            $response = back()->with('status', __('Bakım modu açıldı. Ziyaretçiler bakım sayfasını görüyor; siz siteyi gezebilirsiniz.'));
            $cookie = $maintenance->bypassCookieFor($request->user());

            return $cookie ? $response->withCookie($cookie) : $response;
        }

        $maintenance->disable($request->user());

        return back()->with('status', __('Bakım modu kapatıldı. Site herkese açık.'));
    }
}
