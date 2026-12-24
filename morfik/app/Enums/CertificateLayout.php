<?php

namespace App\Enums;

/** Sertifika yerleşimi: her biri resources/views/certificates/layouts/<değer>.blade.php */
enum CertificateLayout: string
{
    case Classic = 'classic';
    case Modern = 'modern';
    case Minimal = 'minimal';

    public function label(): string
    {
        return match ($this) {
            self::Classic => __('Klasik çerçeve'),
            self::Modern => __('Modern şerit'),
            self::Minimal => __('Sade'),
        };
    }

    /** @return array<string, string> değer => etiket */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
