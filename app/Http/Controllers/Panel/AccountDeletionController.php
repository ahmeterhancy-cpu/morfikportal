<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\AccountDeletionRequest;
use Illuminate\Http\Request;

/** KVKK: öğrenci hesap kapatma talebi oluşturur veya geri çeker; kapatma yönetici onayıyla yapılır. */
class AccountDeletionController extends Controller
{
    public function store(AccountDeletionRequest $request)
    {
        $request->user()->forceFill([
            'deletion_requested_at' => now(),
            'deletion_reason' => $request->validated('reason') ?: null,
        ])->save();

        return redirect()->route('panel.account')->with('status', __('Hesap kapatma talebiniz alındı. Talebiniz incelendikten sonra size e-postayla bilgi verilecek.'));
    }

    public function destroy(Request $request)
    {
        $request->user()->forceFill(['deletion_requested_at' => null, 'deletion_reason' => null])->save();

        return redirect()->route('panel.account')->with('status', __('Hesap kapatma talebiniz geri çekildi.'));
    }
}
