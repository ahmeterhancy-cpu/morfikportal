<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'billing' => 'array',
            'shipping' => 'array',
            'shipped_at' => 'datetime',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function bankTransfers()
    {
        return $this->hasMany(BankTransfer::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    /** Kargolanacak ürünü olan sipariş (teslimat adresi girilmiş). */
    public function needsShipping(): bool
    {
        return ! empty($this->shipping);
    }

    public function shippingStatusLabel(): ?string
    {
        return match ($this->shipping_status) {
            'pending' => __('Kargoya hazırlanıyor'),
            'shipped' => __('Kargoya verildi'),
            default => null,
        };
    }

    /** "Ad Soyad · Tel · Adres, İlçe / İl · KKTC" */
    public function shippingAddressText(): string
    {
        $s = $this->shipping ?? [];
        $region = \App\Services\Shop\Shipping::regions()[$s['region'] ?? ''] ?? '';

        return collect([$s['name'] ?? null, $s['phone'] ?? null, trim(($s['address'] ?? '').', '.($s['district'] ?? '').' / '.($s['city'] ?? ''), ', /'), $s['postcode'] ?? null, $region])
            ->filter()->implode(' · ');
    }
}
