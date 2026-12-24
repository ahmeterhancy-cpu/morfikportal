<?php

namespace App\Enums;

/** Yönetim takvimine elle eklenen kaydın türü. */
enum CalendarEventType: string
{
    case Meeting = 'meeting';
    case Workshop = 'workshop';
    case Live = 'live';
    case Deadline = 'deadline';
    case Holiday = 'holiday';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Meeting => __('Toplantı'),
            self::Workshop => __('Atölye'),
            self::Live => __('Canlı yayın'),
            self::Deadline => __('Son tarih'),
            self::Holiday => __('Tatil / kapalı'),
            self::Other => __('Diğer'),
        };
    }

    /** Rozet tonu (docs/07 durum renkleri). */
    public function tone(): string
    {
        return match ($this) {
            self::Meeting => 'neutral',
            self::Workshop => 'accent',
            self::Live => 'danger',
            self::Deadline => 'warning',
            self::Holiday => 'success',
            self::Other => 'neutral',
        };
    }

    /** @return array<string, string> değer => etiket */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
