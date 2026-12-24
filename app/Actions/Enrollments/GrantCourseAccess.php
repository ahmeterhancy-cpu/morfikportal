<?php

namespace App\Actions\Enrollments;

use App\Enums\EnrollmentSource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;

/** Elle kurs erişimi (yönetim › öğrenci ve kullanıcı içe aktarma). Ömür boyu, hemen başlar. */
class GrantCourseAccess
{
    public function handle(User $user, Course|int $course): Enrollment
    {
        return Enrollment::updateOrCreate(
            ['user_id' => $user->id, 'course_id' => $course instanceof Course ? $course->id : $course, 'source' => EnrollmentSource::Manual],
            ['status' => 'active', 'starts_at' => now(), 'ends_at' => null]
        );
    }
}
