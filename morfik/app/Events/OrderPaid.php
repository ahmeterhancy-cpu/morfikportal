<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;

/** Sipariş ödenip teslim edildiğinde (bildirimler Faz 12'de bu olaya bağlanır). */
class OrderPaid
{
    use Dispatchable;

    public function __construct(public Order $order) {}
}
