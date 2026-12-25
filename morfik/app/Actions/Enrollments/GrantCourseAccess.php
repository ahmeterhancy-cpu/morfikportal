<?php

namespace App\Actions\Enrollments;

use App\Enums\EnrollmentSource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\Booking\CourseMeetingCredits;

/** Elle kurs erişimi (yönetim › öğrenci ve kullanıcı içe aktarma). Ömür boyu, hemen başlar; kursun görüşme hakları da verilir. */
class GrantCourseAccess
{
    public function __construct(private CourseMeetingCredits $credits) {}

    public function handle(User $user, Course|int $course): Enrollment
    {
        $course = $course instanceof Course ? $course : Course::withTrashed()->findOrFail($course);
        $enrollment = Enrollment::updateOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id, 'source' => EnrollmentSource::Manual],
            ['status' => 'active', 'starts_at' => now(), 'ends_at' => null]
        );
        $this->credits->grant($user->id, $course);

        return $enrollment;
    }
}
