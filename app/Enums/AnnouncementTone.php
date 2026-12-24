<?php

namespace App\Enums;

/** Duyuru rengi: yalnız docs/07 token'ları. */
enum AnnouncementTone: string
{
    case Brand = 'brand';
    case Accent = 'accent';
    case Warning = 'warning';

    public function label(): string
    {
        return match ($this) {
            self::Brand => __('Marka (mor)'),
            self::Accent => __('Vurgu (turuncu)'),
            self::Warning => __('Uyarı (sarı)'),
        };
    }

    /** Şerit sınıfları (token renkleri). */
    public function barClasses(): string
    {
        return match ($this) {
            self::Brand => 'bg-brand text-white',
            self::Accent => 'bg-accent text-white',
            self::Warning => 'bg-warning-50 text-warning border-b border-warning/30',
        };
    }

    /** @return array<string, string> değer => etiket */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
