<?php

namespace App\Enums;

/** Yüz yüze etkinliğin alt biçimi (Kurs Oluşturucu › Atölye / Kamp kartı). Boş = normal yüz yüze etkinlik. */
enum CourseFormat: string
{
    case Workshop = 'workshop';
    case Camp = 'camp';

    public function label(): string
    {
        return match ($this) {
            self::Workshop => __('Atölye'),
            self::Camp => __('Kamp'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
