<?php

namespace App\Enums;

enum Role: string
{
    case Student = 'ogrenci';
    case Instructor = 'egitmen';
    case Assistant = 'asistan';
    case Admin = 'yonetici';

    public function label(): string
    {
        return match ($this) {
            self::Student => __('Öğrenci'),
            self::Instructor => __('Eğitmen'),
            self::Assistant => __('Asistan'),
            self::Admin => __('Yönetici'),
        };
    }
}
