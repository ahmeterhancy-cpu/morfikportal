<?php

namespace App\Services\Community;

use App\Models\Course;
use App\Models\Favorite;
use App\Models\User;
use Illuminate\Container\Attributes\Scoped;

/** Favoriler: istek başına tek sorgu (kart listelerinde N+1 olmasın). */
#[Scoped]
class Favorites
{
    /** @var array<int, array<int, true>> kullanıcı id => [kurs id => true] */
    private array $cache = [];

    public function has(?User $user, Course|int $course): bool
    {
        if (! $user) {
            return false;
        }
        $id = $course instanceof Course ? $course->id : $course;

        return isset($this->ids($user)[$id]);
    }

    /** @return array<int, true> */
    public function ids(User $user): array
    {
        return $this->cache[$user->id] ??= array_fill_keys(Favorite::where('user_id', $user->id)->pluck('course_id')->all(), true);
    }

    /** Ekle/çıkar; yeni durumu döndürür. */
    public function toggle(User $user, Course $course): bool
    {
        unset($this->cache[$user->id]);
        $deleted = Favorite::where('user_id', $user->id)->where('course_id', $course->id)->delete();
        if ($deleted) {
            return false;
        }
        Favorite::firstOrCreate(['user_id' => $user->id, 'course_id' => $course->id]);

        return true;
    }
}
