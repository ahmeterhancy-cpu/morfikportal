<?php

namespace App\Services\Courses;

use App\Enums\EventSessionStatus;
use App\Models\Course;

/** Kurs Oluşturucu › Özet kartındaki tamamlanma listesi. `blocking` olanlar eksikken yayınlanamaz. */
final class CourseChecklist
{
    /** @return list<array{key: string, label: string, ok: bool, step: string, blocking: bool}> */
    public static function for(?Course $course): array
    {
        if (! $course || ! $course->exists) {
            return [
                ['key' => 'title', 'label' => __('Başlık'), 'ok' => false, 'step' => 'temel', 'blocking' => true],
            ];
        }

        $items = [
            ['key' => 'title', 'label' => __('Başlık ve bağlantı'), 'ok' => filled($course->title) && filled($course->slug), 'step' => 'temel', 'blocking' => true],
            ['key' => 'cover', 'label' => __('Kapak görseli'), 'ok' => filled($course->cover_path), 'step' => 'temel', 'blocking' => false],
            ['key' => 'about', 'label' => __('Kısa açıklama'), 'ok' => filled($course->summary), 'step' => 'temel', 'blocking' => false],
        ];
        if ($course->hasCurriculum()) {
            $items[] = ['key' => 'lessons', 'label' => __('En az 1 ders'), 'ok' => $course->lessons()->exists(), 'step' => 'mufredat', 'blocking' => true];
        }
        if ($course->hasSessions()) {
            $items[] = ['key' => 'sessions', 'label' => __('Yaklaşan oturum'), 'ok' => $course->sessions()->where('status', '!=', EventSessionStatus::Cancelled->value)->where('starts_at', '>=', now())->exists(), 'step' => 'mufredat', 'blocking' => false];
        }
        $items[] = ['key' => 'price', 'label' => $course->is_free ? __('Fiyat: ücretsiz') : __('Fiyat'), 'ok' => $course->is_free || (int) $course->price > 0, 'step' => 'fiyat', 'blocking' => true];
        $items[] = ['key' => 'seo', 'label' => __('SEO başlığı ve açıklaması'), 'ok' => filled($course->seo_title) && filled($course->seo_description), 'step' => 'yayin', 'blocking' => false];

        return $items;
    }

    public static function missingBlocking(?Course $course): int
    {
        return count(array_filter(self::for($course), fn ($i) => $i['blocking'] && ! $i['ok']));
    }
}
