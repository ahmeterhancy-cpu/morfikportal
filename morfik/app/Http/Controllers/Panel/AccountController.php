<?php

namespace App\Http\Controllers\Panel;

use App\Enums\ConsentType;
use App\Http\Controllers\Controller;
use App\Models\Consent;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();

        return view('panel.dashboard', [
            'user' => $user,
            'enrollmentCount' => $user->enrollments()->count(),
            'orderCount' => $user->orders()->count(),
        ]);
    }

    public function account(Request $request)
    {
        $user = $request->user();
        $etk = (bool) Consent::where('user_id', $user->id)->where('type', ConsentType::Etk->value)->latest('id')->value('granted');

        return view('panel.account', ['user' => $user, 'etk' => $etk]);
    }

    /** Ticari ileti (ETK) iznini aç/kapat; her değişiklik yeni kayıt olarak saklanır. */
    public function consents(Request $request)
    {
        Consent::create([
            'user_id' => $request->user()->id, 'type' => ConsentType::Etk, 'granted' => $request->boolean('etk'),
            'version' => '1', 'ip' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 250),
        ]);

        return back()->with('status', __('İzin tercihiniz kaydedildi.'));
    }
}
