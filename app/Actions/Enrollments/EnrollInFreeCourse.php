<?php

namespace App\Actions\Enrollments;

use App\Enums\EnrollmentSource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use InvalidArgumentException;

/**
 * Ücretsiz online kursa sepetsiz kayıt: sipariş/ödeme oluşmaz, erişim hemen açılır (erişim süresi tanımlıysa bitiş yazılır).
 * Hibrit ücretsiz eğitim oturum üzerinden (sepet → ücretsiz sipariş) alınır; bilet de gerektiği için burada değil.
 */
class EnrollInFreeCourse
{
    /** @throws InvalidArgumentException kullanıcıya gösterilecek mesajla */
    public function handle(User $user, Course $course): Enrollment
    {
        if (! $course->isOnline() || ! $course->isFree() || ! $course->isPubliclyVisible()) {
            throw new InvalidArgumentException(__('Bu eğitime ücretsiz kayıt açık değil.'));
        }

        $enrollment = Enrollment::firstOrNew(['user_id' => $user->id, 'course_id' => $course->id, 'source' => EnrollmentSource::Purchase]);
        if ($enrollment->exists && $enrollment->isActive()) {
            return $enrollment; // zaten kayıtlı
        }

        $enrollment->fill(['status' => 'active', 'starts_at' => now(), 'ends_at' => $course->accessEndsAt()])->save();
        app(\App\Services\Booking\CourseMeetingCredits::class)->grant($user->id, $course);

        return $enrollment;
    }
}
