<?php

namespace App\Enums;

/** Yönetim › Kurslar/Etkinlikler toplu işlemleri. */
enum CourseBulkAction: string
{
    case Publish = 'publish';
    case Draft = 'draft';
    case Archive = 'archive';
    case Trash = 'trash';
    case Restore = 'restore';

    public function label(): string
    {
        return match ($this) {
            self::Publish => __('Yayınla'),
            self::Draft => __('Taslağa al'),
            self::Archive => __('Arşivle'),
            self::Trash => __('Çöpe at'),
            self::Restore => __('Geri yükle'),
        };
    }

    /** Çöp/geri yükleme silme yetkisi ister (yalnız yönetici); durum değişikliği düzenleme yetkisi. */
    public function ability(): string
    {
        return in_array($this, [self::Trash, self::Restore], true) ? 'delete' : 'update';
    }

    public function status(): ?CourseStatus
    {
        return match ($this) {
            self::Publish => CourseStatus::Published,
            self::Draft => CourseStatus::Draft,
            self::Archive => CourseStatus::Archived,
            default => null,
        };
    }

    /** Sekmeye uygun seçenekler: çöpte yalnız geri yükleme. @return array<string, string> */
    public static function options(bool $trash): array
    {
        $cases = $trash ? [self::Restore] : [self::Publish, self::Draft, self::Archive, self::Trash];

        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], $cases), 'l', 'v');
    }
}
