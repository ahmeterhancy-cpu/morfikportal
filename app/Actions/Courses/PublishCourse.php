<?php

namespace App\Actions\Courses;

use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\User;
use App\Services\Courses\CourseSteps;

/** Kurs Oluşturucu › Yayınla: kayıtlı kursun tüm adımları doğrulanır; eksik varsa yayınlanmaz, ilk hatalı adım döner. */
class PublishCourse
{
    /** @return array{step: ?string, errors: array<string, list<string>>} step null = yayınlandı */
    public function handle(Course $course, User $user): array
    {
        $result = CourseSteps::validateForPublish($course, $user);
        if ($result['step'] !== null) {
            return $result;
        }

        $course->status = CourseStatus::Published;
        $course->published_at ??= now();
        $course->save();

        return $result;
    }

    public function unpublish(Course $course): void
    {
        $course->update(['status' => CourseStatus::Draft]);
    }
}
