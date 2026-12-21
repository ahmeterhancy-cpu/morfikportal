<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;

/** Sipariş oluşturuldu (havale bilgileri e-postası bu olaya bağlı). */
class OrderPlaced
{
    use Dispatchable;

    public function __construct(public Order $order) {}
}
