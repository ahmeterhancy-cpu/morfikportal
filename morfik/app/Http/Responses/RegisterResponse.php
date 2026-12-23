<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

class RegisterResponse implements RegisterResponseContract
{
    /** Kayıttan sonra e-posta doğrulama kodu ekranına. */
    public function toResponse($request)
    {
        return $request->wantsJson()
            ? response()->json(['ok' => true], 201)
            : redirect()->route('verification.notice');
    }
}
