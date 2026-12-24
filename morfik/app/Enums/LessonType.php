<?php

namespace App\Enums;

enum LessonType: string
{
    case Video = 'video';
    case Text = 'text';
    case Pdf = 'pdf';
    case Live = 'live';
    case Assignment = 'assignment';

    public function label(): string
    {
        return match ($this) {
            self::Video => __('Video'),
            self::Text => __('Metin'),
            self::Pdf => __('PDF'),
            self::Live => __('Canlı ders'),
            self::Assignment => __('Ödev'),
        };
    }

    /** @return array<string, string> değer => etiket */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
