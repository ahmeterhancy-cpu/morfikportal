<?php

namespace App\Http\Responses;

use App\Support\Navigation;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    /** Yönetim rolleri /yonetim'e, öğrenciler /panel'e (veya gitmek istedikleri sayfaya). */
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        $default = Navigation::currentRole() ? url('/yonetim') : url('/panel');

        return redirect()->intended($default);
    }
}
