<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Community\AnonymizeUser;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

/** KVKK hesap kapatma talepleri (yalnız yönetici): onayla → kişisel veriler anonimleşir, hesap kapanır; reddet → talep kapanır. */
class AccountDeletionController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);

        return view('admin.deletions', [
            'pending' => User::whereNotNull('deletion_requested_at')->with('roles')->withCount(['orders', 'enrollments'])->oldest('deletion_requested_at')->get(),
            'done' => User::onlyTrashed()->whereNotNull('anonymized_at')->latest('anonymized_at')->limit(30)->get(),
        ]);
    }

    public function approve(Request $request, int $user, AnonymizeUser $anonymize)
    {
        $this->adminOnly($request);
        $target = User::whereNotNull('deletion_requested_at')->findOrFail($user);

        if ($target->hasAnyRole(['yonetici', 'asistan', 'egitmen'])) {
            return back()->withErrors(['user' => __('Ekip üyesinin hesabı buradan kapatılamaz; önce Kullanıcılar ekranından rolünü öğrenciye çevirin.')]);
        }

        $anonymize->handle($target);

        return back()->with('status', __('Hesap kapatıldı ve kişisel veriler anonimleştirildi (#:id). Sipariş ve fatura kayıtları korunuyor.', ['id' => $target->id]));
    }

    public function reject(Request $request, int $user)
    {
        $this->adminOnly($request);
        $target = User::whereNotNull('deletion_requested_at')->findOrFail($user);
        $target->forceFill(['deletion_requested_at' => null, 'deletion_reason' => null])->save();

        return back()->with('status', __(':name için talep kapatıldı; hesap açık kaldı.', ['name' => $target->name]));
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
