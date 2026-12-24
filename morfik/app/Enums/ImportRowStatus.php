<?php

namespace App\Enums;

/** İçe aktarma önizlemesinde satır durumu. */
enum ImportRowStatus: string
{
    case New = 'new';
    case Update = 'update';
    case Unchanged = 'unchanged';
    case Error = 'error';

    public function label(): string
    {
        return match ($this) {
            self::New => __('Yeni'),
            self::Update => __('Güncellenecek'),
            self::Unchanged => __('Değişiklik yok'),
            self::Error => __('Hata'),
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::New => 'success',
            self::Update => 'brand',
            self::Unchanged => 'neutral',
            self::Error => 'danger',
        };
    }
}
