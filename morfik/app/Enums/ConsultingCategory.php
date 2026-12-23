<?php

namespace App\Enums;

/** Danışmanlık paketi kategorisi; her biri sitede ayrı sayfada listelenir. */
enum ConsultingCategory: string
{
    case Consulting = 'danismanlik';
    case Healing = 'sifa';

    public function label(): string
    {
        return match ($this) {
            self::Consulting => __('Danışmanlıklar'),
            self::Healing => __('Şifa ve Enerji Çalışmaları'),
        };
    }

    public function url(): string
    {
        return match ($this) {
            self::Consulting => '/danismanlik',
            self::Healing => '/sifa-ve-enerji',
        };
    }

    public function intro(): string
    {
        return match ($this) {
            self::Consulting => __('Paketi satın alın, ardından panelinizden müsait bir saat seçerek randevunuzu oluşturun.'),
            self::Healing => __('Enerji ve şifa seansları. Seansı satın alın, ardından panelinizden müsait bir saat seçerek randevunuzu oluşturun.'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}
