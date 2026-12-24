<?php

namespace App\Enums;

/**
 * Online: video/ders müfredatı. Yüz yüze: tarihli oturumlar (atölye/kamp ve canlı online dahil).
 * Hibrit: online müfredat + tarihli oturum; satın alma oturum üzerinden, hem erişim hem bilet verir.
 */
enum CourseType: string
{
    case Online = 'online';
    case InPerson = 'in_person';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::Online => __('Online kurs'),
            self::InPerson => __('Yüz yüze'),
            self::Hybrid => __('Hibrit'),
        };
    }

    /** Bölüm/ders müfredatı var mı (online erişim)? */
    public function hasCurriculum(): bool
    {
        return $this !== self::InPerson;
    }

    /** Tarihli oturumları (bilet, kontenjan, yoklama) var mı? */
    public function hasSessions(): bool
    {
        return $this !== self::Online;
    }

    /** Yönetimde hangi listede durur: 'online' = Kurslar, 'in_person' = Etkinlikler. */
    public function group(): string
    {
        return $this === self::InPerson ? 'in_person' : 'online';
    }

    /** @return list<string> liste grubunun tür değerleri */
    public static function forGroup(string $group): array
    {
        return $group === 'in_person' ? [self::InPerson->value] : [self::Online->value, self::Hybrid->value];
    }

    /** @return list<string> müfredatı olan türler */
    public static function curriculumValues(): array
    {
        return [self::Online->value, self::Hybrid->value];
    }

    /** @return list<string> oturumu olan türler */
    public static function sessionValues(): array
    {
        return [self::InPerson->value, self::Hybrid->value];
    }

    /** @return array<string, string> değer => etiket */
    public static function options(): array
    {
        return array_column(array_map(fn (self $c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
