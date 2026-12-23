<?php

namespace App\Http\Controllers\Site;

use App\Enums\ConsentType;
use App\Http\Controllers\Controller;
use App\Models\Consent;
use Illuminate\Http\Request;

/** Çerez tercihi: tarayıcıda `mp_consent` çerezi + denetim için consents kaydı. */
class ConsentController extends Controller
{
    public const COOKIE = 'mp_consent';

    public function store(Request $request)
    {
        $analytics = $request->boolean('analytics');
        $marketing = $request->boolean('marketing');

        foreach ([ConsentType::CerezAnalitik->value => $analytics, ConsentType::CerezPazarlama->value => $marketing] as $type => $granted) {
            Consent::create([
                'user_id' => $request->user()?->id,
                'type' => $type,
                'version' => (string) config('morfik.consent_version', '1'),
                'granted' => $granted,
                'ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 250),
            ]);
        }

        $value = json_encode(['a' => (int) $analytics, 'm' => (int) $marketing, 'v' => 1]);

        return response()->json(['ok' => true])->cookie(self::COOKIE, $value, 60 * 24 * 180, '/', null, $request->isSecure(), false, false, 'lax');
    }
}
