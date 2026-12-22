<?php

namespace App\Services\Shop;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Fiziksel ürün stoğu. Sipariş oluşurken stok ayrılır (satır kilidiyle, eksiye düşmez);
 * sipariş iptal edilince geri verilir. Ödenip iade edilen siparişte stok geri dönmez (ürün gönderilmiş olabilir).
 */
class Stock
{
    /** PlaceOrder işlemi içinde çağrılır. */
    public function reserve(OrderItem $item): void
    {
        if ($item->purchasable_type !== 'product') {
            return;
        }
        $product = Product::whereKey($item->purchasable_id)->lockForUpdate()->first();
        if (! $product?->isPhysical()) {
            return;
        }
        if ((int) $product->stock < $item->quantity) {
            throw new InvalidArgumentException(__(':t için yeterli stok kalmadı.', ['t' => $product->title]));
        }
        $product->decrement('stock', $item->quantity);
        $item->update(['meta' => array_merge($item->meta ?? [], ['reserved' => $item->quantity])]);
    }

    /** İdempotent: her kalem bir kez geri verilir. */
    public function release(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order->items()->where('purchasable_type', 'product')->lockForUpdate()->get() as $item) {
                $reserved = (int) ($item->meta['reserved'] ?? 0);
                if ($reserved < 1 || ($item->meta['released'] ?? false)) {
                    continue;
                }
                Product::whereKey($item->purchasable_id)->increment('stock', $reserved);
                $item->update(['meta' => array_merge($item->meta, ['released' => true])]);
            }
        });
    }
}
