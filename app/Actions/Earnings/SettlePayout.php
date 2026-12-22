<?php

namespace App\Actions\Earnings;

use App\Models\Earning;
use App\Models\Payout;
use App\Models\User;
use App\Services\Earnings\EarningsService;
use Illuminate\Support\Facades\DB;

/** Bir kişinin ödenebilir bakiyesini "havale ile ödendi" olarak kapatır. Para site tarafından gönderilmez. */
class SettlePayout
{
    /** @return Payout|null bakiye pozitif değilse null */
    public function handle(User $beneficiary, User $admin, ?string $reference = null): ?Payout
    {
        return DB::transaction(function () use ($beneficiary, $admin, $reference) {
            $managerId = app(EarningsService::class)->managerId();

            $rows = Earning::payable()->where('party', '!=', 'system')->where('party', '!=', 'pool')
                ->where(fn ($q) => $q->where('user_id', $beneficiary->id)->when($managerId === $beneficiary->id, fn ($q) => $q->orWhere(fn ($q) => $q->where('party', 'manager')->whereNull('user_id'))))
                ->lockForUpdate()->get();

            $amount = (int) $rows->sum('amount');
            if ($amount <= 0) {
                return null;
            }

            $payout = Payout::create([
                'user_id' => $beneficiary->id, 'amount' => $amount, 'iban_snapshot' => $beneficiary->payout_iban,
                'reference' => $reference, 'paid_by' => $admin->id, 'paid_at' => now(),
            ]);
            Earning::whereIn('id', $rows->pluck('id'))->update(['status' => 'paid', 'user_id' => $beneficiary->id, 'payout_id' => $payout->id]);

            return $payout;
        });
    }
}
