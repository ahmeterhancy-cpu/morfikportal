<?php

namespace App\Services\Sales;

/** Sipariş kalemi türleri (morph takma adları) → rapor grubu etiketi ve grafik rengi (docs/07 token sınıfları). */
class SalesGroups
{
    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            'course' => __('Online eğitim'),
            'course_session' => __('Etkinlik'),
            'consulting_package' => __('Danışmanlık'),
            'subscription_plan' => __('Abonelik'),
            'product' => __('Mağaza'),
        ];
    }

    public static function label(?string $type): string
    {
        return self::labels()[$type] ?? (string) $type;
    }

    /** HTML çubuk sınıfı (Tailwind taraması için sınıf adları tam yazılır). */
    public static function bg(string $type): string
    {
        return match ($type) {
            'course' => 'bg-brand',
            'course_session' => 'bg-accent',
            'consulting_package' => 'bg-success',
            'subscription_plan' => 'bg-warning',
            'product' => 'bg-brand-700',
            default => 'bg-muted',
        };
    }

    /** SVG için yazı rengi sınıfı; şekil `fill="currentColor"` ile boyanır. */
    public static function fill(string $type): string
    {
        return match ($type) {
            'course' => 'text-brand',
            'course_session' => 'text-accent',
            'consulting_package' => 'text-success',
            'subscription_plan' => 'text-warning',
            'product' => 'text-brand-700',
            default => 'text-muted',
        };
    }
}
