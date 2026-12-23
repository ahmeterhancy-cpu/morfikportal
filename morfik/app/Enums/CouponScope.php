<?php

namespace App\Enums;

enum CouponScope: string
{
    case All = 'all';
    case Course = 'course';
    case Category = 'category';

    public function label(): string
    {
        return match ($this) {
            self::All => __('Tüm ürünler'),
            self::Course => __('Seçili kurslar'),
            self::Category => __('Seçili kategoriler'),
        };
    }

    /** @return array<string, string> değer => etiket */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
