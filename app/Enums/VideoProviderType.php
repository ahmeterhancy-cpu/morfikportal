<?php

namespace App\Enums;

enum VideoProviderType: string
{
    case Bunny = 'bunny';
    case Vimeo = 'vimeo';
    case Youtube = 'youtube';

    public function label(): string
    {
        return match ($this) {
            self::Bunny => __('Bunny Stream'),
            self::Vimeo => __('Vimeo'),
            self::Youtube => __('YouTube'),
        };
    }

    /** @return array<string, string> değer => etiket */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
