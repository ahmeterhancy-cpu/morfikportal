<?php

namespace App\Enums;

/** Kursla gelen birebir görüşme hakkı hangi eğitmenlerle kullanılabilir. */
enum MeetingInstructorScope: string
{
    case All = 'all';
    case Lead = 'lead';

    public function label(): string
    {
        return match ($this) {
            self::All => __('Kursun tüm eğitmenleri'),
            self::Lead => __('Yalnız sorumlu eğitmen'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}
