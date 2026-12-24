<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Bekleyen veya başarısız siparişi iptal eder (yönetici ya da sipariş sahibi). Ödenmiş sipariş iptal edilmez (iade kullanılır).
 * Ayrılan stok `Order::updated` dinleyicisiyle geri döner.
 */
class CancelPendingOrder
{
    public function handle(Order $order, ?User $by = null, ?string $note = null): bool
    {
        return DB::transaction(function () use ($order, $by, $note) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $locked || ! in_array($locked->status, [OrderStatus::Pending, OrderStatus::Failed], true)) {
                return false;
            }
            $locked->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);
            OrderEvent::record($locked, 'cancelled', $by, $note);
            $order->setRawAttributes($locked->getAttributes(), true);

            return true;
        });
    }
}
