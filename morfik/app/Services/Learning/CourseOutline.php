<?php

namespace App\Services\Learning;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Kursun öğrenciye görünen ders sırası ve her dersin durumu.
 * Sıra: bölümler (sort_order, id) → bölüm içi dersler (sort_order, id) → bölümsüz dersler.
 */
class CourseOutline
{
    public function __construct(private CourseAccess $access) {}

    /** @return Collection<int, Lesson> */
    public function ordered(Course $course): Collection
    {
        $course->loadMissing(['sections', 'lessons']);
        $sort = fn (Collection $c) => $c->sortBy([['sort_order', 'asc'], ['id', 'asc']]);
        $sections = $sort($course->sections)->values();
        $sectionIds = $sections->pluck('id')->all();

        return $sections->flatMap(fn ($s) => $sort($course->lessons->where('section_id', $s->id)))
            ->concat($sort($course->lessons->filter(fn ($l) => ! in_array($l->section_id, $sectionIds, true))))
            ->values();
    }

    /**
     * Ders başına durum: done, unlock_at (null = açık), section.
     *
     * @return Collection<int, array{lesson: Lesson, done: bool, unlock_at: ?CarbonInterface}>
     */
    public function states(User $user, Course $course, array $doneIds): Collection
    {
        $start = $this->access->startedAt($user, $course);

        return $this->ordered($course)->map(fn (Lesson $l) => [
            'lesson' => $l,
            'done' => in_array($l->id, $doneIds, true),
            'unlock_at' => $this->access->unlockAt($l, $start),
        ]);
    }

    /**
     * Bölümlere göre gruplu görünüm (kenar çubuğu için).
     *
     * @return Collection<int, array{title: ?string, items: Collection}>
     */
    public function grouped(Course $course, Collection $states): Collection
    {
        $titles = $course->sections->pluck('title', 'id');

        return $states->groupBy(fn ($s) => $titles->has($s['lesson']->section_id) ? $s['lesson']->section_id : 0)
            ->map(fn ($items, $sid) => ['title' => $titles[$sid] ?? null, 'items' => $items->values()])
            ->values();
    }

    /** Açık (kilitsiz) komşu ders: $dir = -1 önceki, 1 sonraki. */
    public function neighbour(Collection $states, int $lessonId, int $dir): ?Lesson
    {
        $i = $states->search(fn ($s) => $s['lesson']->id === $lessonId);
        if ($i === false) {
            return null;
        }
        for ($j = $i + $dir; $j >= 0 && $j < $states->count(); $j += $dir) {
            if ($states[$j]['unlock_at'] === null) {
                return $states[$j]['lesson'];
            }
        }

        return null;
    }
}
