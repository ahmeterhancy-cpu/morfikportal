<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Earnings\SettlePayout;
use App\Http\Controllers\Controller;
use App\Models\Earning;
use App\Models\Payout;
use App\Models\User;
use App\Services\Earnings\EarningsService;
use Illuminate\Http\Request;

/** Yönetim › Hakedişler (yönetici): kim ne kadar alacaklı, havale ile ödendi işaretleme. Eğitmen: Kazançlarım. */
class EarningController extends Controller
{
    public function index(Request $request, EarningsService $earnings)
    {
        $this->adminOnly($request);
        $managerId = $earnings->managerId();

        $open = Earning::whereIn('party', ['instructor', 'manager'])->where('status', 'open')->get(['user_id', 'party', 'amount', 'available_at']);
        $balances = [];
        foreach ($open as $e) {
            $uid = $e->user_id ?? ($e->party === 'manager' ? $managerId : null);
            if (! $uid) {
                continue;
            }
            $balances[$uid]['payable'] = ($balances[$uid]['payable'] ?? 0) + ($e->available_at <= now() ? $e->amount : 0);
            $balances[$uid]['held'] = ($balances[$uid]['held'] ?? 0) + ($e->available_at > now() ? $e->amount : 0);
        }
        $users = User::whereIn('id', array_keys($balances))->get()->keyBy('id');

        $sum = fn (string $party) => (int) Earning::where('party', $party)->whereIn('status', ['open', 'paid'])->sum('amount');

        return view('admin.earnings.index', [
            'balances' => $balances, 'users' => $users,
            'systemTotal' => $sum('system'), 'managerTotal' => $sum('manager'),
            'poolWaiting' => (int) Earning::where('party', 'pool')->where('status', 'open')->sum('amount'),
            'paidTotal' => (int) Payout::sum('amount'),
            'managerMissing' => ! $managerId,
            'me' => $request->user(),
            'payouts' => Payout::with('user')->latest('paid_at')->limit(30)->get(),
            'recent' => Earning::with(['user', 'course', 'orderItem'])->whereIn('party', ['instructor', 'manager'])->latest('id')->limit(30)->get(),
        ]);
    }

    public function pay(Request $request, User $user, SettlePayout $payOut)
    {
        $this->adminOnly($request);
        $v = $request->validate(['reference' => ['nullable', 'string', 'max:120']], [], ['reference' => 'açıklama / dekont no']);
        $payout = $payOut->handle($user, $request->user(), $v['reference'] ?? null);

        return back()->with($payout ? 'status' : 'error', $payout
            ? __(':name için :amount ödendi olarak işaretlendi.', ['name' => $user->name, 'amount' => money($payout->amount)])
            : __('Ödenebilir bakiye yok.'));
    }

    /** Eğitmenin kendi kazançları. */
    public function mine(Request $request)
    {
        $user = $this->instructor($request);
        $rows = Earning::where('user_id', $user->id)->where('party', 'instructor');

        return view('admin.earnings.mine', [
            'user' => $user,
            'payable' => (int) (clone $rows)->payable()->sum('amount'),
            'held' => (int) (clone $rows)->held()->sum('amount'),
            'paid' => (int) Payout::where('user_id', $user->id)->sum('amount'),
            'lines' => (clone $rows)->with(['course', 'orderItem'])->latest('id')->paginate(30),
            'payouts' => Payout::where('user_id', $user->id)->latest('paid_at')->limit(20)->get(),
            'holdDays' => (int) setting('commission.hold_days', 14),
        ]);
    }

    public function updateMine(Request $request)
    {
        return $this->saveIban($request, $this->instructor($request));
    }

    /** Yönetici kendi (yönetici payı için) IBAN bilgisini girer. */
    public function updateAdminIban(Request $request)
    {
        $this->adminOnly($request);

        return $this->saveIban($request, $request->user());
    }

    private function saveIban(Request $request, User $user)
    {
        $request->merge(['payout_iban' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('payout_iban')))]);
        $v = $request->validate([
            'payout_iban' => ['nullable', 'regex:/^TR\d{24}$/'],
            'payout_holder' => ['nullable', 'required_with:payout_iban', 'string', 'max:150'],
        ], ['payout_iban.regex' => __('IBAN, TR ile başlayan 26 karakter olmalı.')], ['payout_iban' => 'IBAN', 'payout_holder' => 'hesap sahibi']);

        $user->forceFill(['payout_iban' => $v['payout_iban'] ?: null, 'payout_holder' => $v['payout_holder'] ?? null])->save();

        return back()->with('status', __('Ödeme bilgileriniz kaydedildi.'));
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }

    private function instructor(Request $request): User
    {
        abort_unless($request->user()->hasRole('egitmen'), 403);

        return $request->user();
    }
}
