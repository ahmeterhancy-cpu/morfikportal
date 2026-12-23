<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\EmailVerificationCode;
use Illuminate\Http\Request;

class EmailCodeController extends Controller
{
    public function show(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect('/panel');
        }

        return view('auth.verify-code');
    }

    public function verify(Request $request, EmailVerificationCode $codes)
    {
        $request->validate(['code' => ['required', 'digits:6']], [], ['code' => 'kod']);

        $result = $codes->verify($request->user(), $request->input('code'));

        return match ($result) {
            'ok' => redirect()->intended('/panel')->with('status', __('E-posta adresiniz doğrulandı.')),
            'locked' => back()->withErrors(['code' => __('Çok fazla hatalı deneme. Yeni kod isteyin.')]),
            'expired' => back()->withErrors(['code' => __('Kodun süresi doldu. Yeni kod isteyin.')]),
            default => back()->withErrors(['code' => __('Kod hatalı.')]),
        };
    }

    public function resend(Request $request, EmailVerificationCode $codes)
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect('/panel');
        }
        if (! $codes->canResend($user)) {
            return back()->withErrors(['code' => __('Yeni kod için lütfen bir dakika bekleyin.')]);
        }

        $codes->send($user);

        return back()->with('status', __('Yeni kod gönderildi.'));
    }
}
