<?php

namespace App\Actions\Courses;

use App\Enums\CourseBulkAction;
use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Seçili kurslara toplu durum değişikliği / çöp / geri yükleme. Tek kayıt bile yetkisizse hiçbirine dokunulmaz. */
class ApplyCourseBulkAction
{
    /** @param list<int> $ids @return int etkilenen kayıt sayısı */
    public function handle(User $user, string $type, CourseBulkAction $action, array $ids): int
    {
        $courses = Course::withTrashed()->whereIn('type', \App\Enums\CourseType::forGroup($type))->whereIn('id', $ids)->get();

        if ($courses->count() !== count(array_unique($ids))) {
            throw new AuthorizationException;
        }
        foreach ($courses as $course) {
            Gate::forUser($user)->authorize($action->ability(), $course);
        }

        return DB::transaction(function () use ($courses, $action) {
            $n = 0;
            foreach ($courses as $course) {
                if ($action === CourseBulkAction::Trash) {
                    $n += $course->trashed() ? 0 : (int) $course->delete();

                    continue;
                }
                if ($action === CourseBulkAction::Restore) {
                    $n += $course->trashed() ? (int) $course->restore() : 0;

                    continue;
                }
                if ($course->trashed()) {
                    continue; // çöpteki kaydın durumu değiştirilmez
                }

                $course->status = $action->status();
                if ($course->status === CourseStatus::Published && ! $course->published_at) {
                    $course->published_at = now();
                }
                $n += (int) $course->isDirty();
                $course->save();
            }

            return $n;
        });
    }
}
