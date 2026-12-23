<?php

namespace App\Enums;

enum QuestionType: string
{
    case Single = 'single';
    case Multiple = 'multiple';
    case TrueFalse = 'true_false';
    case Open = 'open';

    public function label(): string
    {
        return match ($this) {
            self::Single => __('Tek seçim'),
            self::Multiple => __('Çoklu seçim'),
            self::TrueFalse => __('Doğru / Yanlış'),
            self::Open => __('Açık uçlu'),
        };
    }

    /** Seçenekli (otomatik puanlanan) soru mu */
    public function hasOptions(): bool
    {
        return $this !== self::Open;
    }

    /** @return array<string, string> değer => etiket */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
