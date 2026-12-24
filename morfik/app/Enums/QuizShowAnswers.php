<?php

namespace App\Enums;

/** Doğru cevaplar ve açıklamalar öğrenciye ne zaman gösterilir. */
enum QuizShowAnswers: string
{
    case AfterSubmit = 'after_submit';
    case Never = 'never';

    public function label(): string
    {
        return match ($this) {
            self::AfterSubmit => __('Gönderimden sonra göster'),
            self::Never => __('Gösterme'),
        };
    }

    /** @return array<string, string> değer => etiket */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
