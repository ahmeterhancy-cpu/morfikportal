<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Sipariş işlem geçmişi: onay, ret, iptal, iade, kargo, not, fatura. */
class OrderEvent extends Model
{
    protected $guarded = [];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(Order $order, string $action, ?User $by = null, ?string $note = null): self
    {
        return self::create(['order_id' => $order->id, 'user_id' => $by?->id, 'action' => $action, 'note' => $note ? mb_substr($note, 0, 500) : null]);
    }

    public function label(): string
    {
        return match ($this->action) {
            'approved' => __('Havale onaylandı'),
            'rejected' => __('Havale reddedildi'),
            'cancelled' => __('Sipariş iptal edildi'),
            'refunded' => __('İade edildi'),
            'shipped' => __('Kargo bilgisi girildi'),
            'note' => __('Yönetici notu güncellendi'),
            'invoice' => __('Fatura bilgisi güncellendi'),
            default => $this->action,
        };
    }
}
