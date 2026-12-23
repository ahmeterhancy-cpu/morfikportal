<?php

namespace App\Enums;

enum ProductType: string
{
    case Digital = 'digital';
    case Physical = 'physical';

    public function label(): string
    {
        return match ($this) {
            self::Digital => __('Dijital (indirilebilir)'),
            self::Physical => __('Fiziksel (kargoyla)'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}
