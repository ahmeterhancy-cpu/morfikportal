<?php

namespace App\Enums;

enum SubscriptionPeriod: string
{
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => __('Aylık'),
            self::Yearly => __('Yıllık'),
        };
    }

    /** @return array<string, string> değer => etiket */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
