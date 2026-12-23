<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Bekliyor'),
            self::Paid => __('Ödendi'),
            self::Failed => __('Başarısız'),
            self::Cancelled => __('İptal'),
            self::Refunded => __('İade'),
        };
    }

    /** @return array<string, string> değer => etiket */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
