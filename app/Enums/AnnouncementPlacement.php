<?php

namespace App\Enums;

enum AnnouncementPlacement: string
{
    case Bar = 'bar';
    case Popup = 'popup';

    public function label(): string
    {
        return match ($this) {
            self::Bar => __('Üst şerit'),
            self::Popup => __('Açılır pencere (ana sayfa)'),
        };
    }

    /** @return array<string, string> değer => etiket */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
