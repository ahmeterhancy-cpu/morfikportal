<?php

namespace App\Services\Booking;

use App\Enums\MeetingInstructorScope;
use App\Models\AvailabilityRule;
use App\Models\ConsultingCredit;
use App\Models\ConsultingPackage;
use App\Models\Course;
use App\Models\InstructorProfile;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Eğitmen profilindeki "Randevu al" bölümü: eğitmenin paketleri, görüşme hakkı veren eğitimleri ve giriş yapmış
 * öğrencinin bu eğitmenle kullanabileceği haklarla ay takvimi. Modül kapalıysa, eğitmen kapatmışsa ya da
 * eğitmenin ne müsaitliği ne paketi varsa bölüm yoktur (null).
 */
class InstructorBooking
{
    public function __construct(private AvailabilityService $availability) {}

    /**
     * @return array{packages: Collection, available: bool, courses: Collection, credits: Collection, credit: ?ConsultingCredit, days: array<string, list<string>>}|null
     */
    public function forProfile(InstructorProfile $profile, ?User $viewer, ?int $creditId = null): ?array
    {
        if (! feature('appointments') || ! $profile->accepts_bookings) {
            return null;
        }
        $instructor = $profile->user;
        $packages = ConsultingPackage::where('is_active', true)->where('instructor_id', $instructor->id)->orderBy('sort_order')->orderBy('price')->get();
        $available = AvailabilityRule::where('instructor_id', $instructor->id)->where('is_active', true)->exists();
        if ($packages->isEmpty() && ! $available) {
            return null;
        }

        // Bu eğitmenle birebir görüşme hakkı veren yayındaki eğitimler
        $courses = Course::published()->forInstructor($instructor->id)->where('meeting_credits', '>', 0)
            ->where(fn ($q) => $q->where('meeting_instructors', MeetingInstructorScope::All->value)->orWhere('instructor_id', $instructor->id))
            ->orderBy('title')->get(['id', 'title', 'slug', 'type', 'meeting_credits', 'meeting_minutes']);

        $credits = collect();
        if ($viewer && $available) {
            $credits = ConsultingCredit::usable()->with(['package', 'course.instructors'])->where('user_id', $viewer->id)
                ->orderByRaw('expires_at is null')->orderBy('expires_at')->get()
                ->filter(fn (ConsultingCredit $c) => $c->allowsInstructor($instructor))->values();
        }
        $credit = $credits->firstWhere('id', $creditId) ?? $credits->first();

        return [
            'packages' => $packages,
            'available' => $available,
            'courses' => $courses,
            'credits' => $credits,
            'credit' => $credit,
            'days' => $credit ? $this->availability->bookableDays($instructor, $credit->durationMinutes()) : [],
        ];
    }
}
