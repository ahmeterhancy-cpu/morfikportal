<?php

namespace App\Enums;

enum EnrollmentSource: string
{
    case Purchase = 'purchase';
    case Subscription = 'subscription';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Purchase => __('Satın alma'),
            self::Subscription => __('Abonelik'),
            self::Manual => __('Elle'),
        };
    }

    /** @return array<string, string> değer => etiket */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
