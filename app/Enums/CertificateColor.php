<?php

namespace App\Enums;

/**
 * Sertifika renk paleti: docs/07 token'ları (serbest hex yok). PDF dompdf ile üretildiği için
 * hex değeri burada tutulur; yönetim ekranındaki örnek kutular Tailwind sınıfını kullanır.
 */
enum CertificateColor: string
{
    case Brand = 'brand';
    case BrandDark = 'brand_dark';
    case Accent = 'accent';
    case Ink = 'ink';
    case Success = 'success';
    case Muted = 'muted';

    public function label(): string
    {
        return match ($this) {
            self::Brand => __('Mor'),
            self::BrandDark => __('Koyu mor'),
            self::Accent => __('Turuncu'),
            self::Ink => __('Antrasit'),
            self::Success => __('Yeşil'),
            self::Muted => __('Gri'),
        };
    }

    /** docs/07 token değeri */
    public function hex(): string
    {
        return match ($this) {
            self::Brand => '#7027b5',
            self::BrandDark => '#571c8f',
            self::Accent => '#a4501a',
            self::Ink => '#14181f',
            self::Success => '#276f44',
            self::Muted => '#596270',
        };
    }

    /** Yönetim ekranındaki renk örneği (Tailwind token sınıfı) */
    public function swatchClass(): string
    {
        return match ($this) {
            self::Brand => 'bg-brand',
            self::BrandDark => 'bg-brand-700',
            self::Accent => 'bg-accent',
            self::Ink => 'bg-ink',
            self::Success => 'bg-success',
            self::Muted => 'bg-muted',
        };
    }

    public function borderClass(): string
    {
        return match ($this) {
            self::Brand => 'border-brand',
            self::BrandDark => 'border-brand-700',
            self::Accent => 'border-accent',
            self::Ink => 'border-ink',
            self::Success => 'border-success',
            self::Muted => 'border-muted',
        };
    }

    /** @return array<string, string> değer => etiket */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
