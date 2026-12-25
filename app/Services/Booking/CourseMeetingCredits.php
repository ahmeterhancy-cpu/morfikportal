<?php

namespace App\Services\Booking;

use App\Models\ConsultingCredit;
use App\Models\Course;

/**
 * Eğitimle gelen birebir görüşme hakları. Satın alma (sipariş kalemi başına bir kez), ücretsiz kayıt ve elle erişim
 * hakkı verir; abonelikle erişim vermez. İade siparişin kalemine bağlı hakları RefundOrder sıfırlar.
 */
class CourseMeetingCredits
{
    /** @param  ?int  $orderItemId  null = ücretsiz kayıt / elle erişim (kişi ve kurs başına bir kez) */
    public function grant(int $userId, Course $course, ?int $orderItemId = null): ?ConsultingCredit
    {
        $count = (int) $course->meeting_credits;
        if ($count < 1) {
            return null;
        }

        return ConsultingCredit::firstOrCreate(
            ['user_id' => $userId, 'course_id' => $course->id, 'order_item_id' => $orderItemId],
            [
                'consulting_package_id' => null, 'total' => $count, 'remaining' => $count,
                'duration_minutes' => (int) ($course->meeting_minutes ?: 60),
                'expires_at' => $course->meeting_validity_days ? now()->addDays((int) $course->meeting_validity_days)->endOfDay() : null,
            ]
        );
    }

    /** Elle verilen/ücretsiz erişim kaldırılınca kullanılmamış haklar sıfırlanır (planlı randevular kalır). */
    public function revokeUnordered(int $userId, int $courseId): void
    {
        ConsultingCredit::where('user_id', $userId)->where('course_id', $courseId)->whereNull('order_item_id')->update(['remaining' => 0]);
    }
}
