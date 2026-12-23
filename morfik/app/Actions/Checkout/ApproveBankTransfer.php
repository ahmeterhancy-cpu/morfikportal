<?php

namespace App\Actions\Checkout;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

/** Yönetici havale/EFT siparişini onaylar: ödeme kaydı ve teslim kart ödemesiyle aynı yoldan. */
class ApproveBankTransfer
{
    public function __construct(private CompleteOrder $complete) {}

    public function handle(Order $order, User $admin): string
    {
        $result = $this->complete->handle($order, 'bank_transfer', 'BT-'.$order->number, $order->total, ['approved_by' => $admin->id]);

        if ($result === 'completed' || $result === 'already_paid') {
            $order->bankTransfers()->whereNull('approved_at')->update(['approved_by' => $admin->id, 'approved_at' => now()]);
        }

        return $result;
    }

    public function reject(Order $order, User $admin, ?string $note = null): void
    {
        if ($order->status !== OrderStatus::Pending) {
            return;
        }
        $order->bankTransfers()->update(['rejected_at' => now(), 'note' => $note]);
        $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);
    }
}
