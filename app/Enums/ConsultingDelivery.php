<?php

namespace App\Enums;

/** Danışmanlık paketinin görüşme şekli. */
enum ConsultingDelivery: string
{
    case Online = 'online';
    case InPerson = 'in_person';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Online => __('Online'),
            self::InPerson => __('Yüz yüze'),
            self::Both => __('Online veya yüz yüze'),
        };
    }

    public function allowsOnline(): bool
    {
        return $this !== self::InPerson;
    }

    public function allowsInPerson(): bool
    {
        return $this !== self::Online;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}
