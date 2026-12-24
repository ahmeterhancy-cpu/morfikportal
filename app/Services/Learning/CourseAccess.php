<?php

namespace App\Services\Learning;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Kim hangi kursu izleyebilir: aktif erişim kaydı veya kapsayan aktif abonelik. */
class CourseAccess
{
    public function canAccess(?User $user, Course $course): bool
    {
        if (! $user) {
            return false;
        }

        return $this->enrollment($user, $course) || $this->viaSubscription($user, $course);
    }

    public function enrollment(User $user, Course $course): bool
    {
        return $user->enrollments()->where('course_id', $course->id)->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->exists();
    }

    public function viaSubscription(User $user, Course $course): bool
    {
        if (! feature('membership_page')) {
            return false;
        }

        return Subscription::where('user_id', $user->id)->where('status', 'active')->where('ends_at', '>', now())
            ->whereHas('plan', fn ($p) => $p->where('is_active', true)->where(fn ($w) => $w
                ->where('includes_all_courses', true)
                ->orWhereHas('courses', fn ($c) => $c->whereKey($course->id))))
            ->exists();
    }

    /** Öğrencinin erişebildiği online kurslar (satın alınan + abonelikle gelen). */
    public function courses(User $user)
    {
        $purchased = $user->enrollments()->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->pluck('course_id');

        $subscribed = collect();
        if (feature('membership_page')) {
            $plans = Subscription::with('plan.courses')->where('user_id', $user->id)->where('status', 'active')->where('ends_at', '>', now())->get()->pluck('plan');
            $subscribed = $plans->contains(fn ($p) => $p->includes_all_courses)
                ? Course::published()->whereIn('type', \App\Enums\CourseType::curriculumValues())->pluck('id')
                : $plans->flatMap(fn ($p) => $p->courses->pluck('id'));
        }

        return Course::published()->whereIn('type', \App\Enums\CourseType::curriculumValues())->whereIn('id', $purchased->merge($subscribed)->unique())->get();
    }

    /** Erişimin başladığı an (kademeli açılış için): en eski aktif kayıt, yoksa kapsayan abonelik. */
    public function startedAt(User $user, Course $course): ?CarbonInterface
    {
        $enrollment = $user->enrollments()->where('course_id', $course->id)->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->orderBy('id')->get()
            ->map(fn ($e) => $e->starts_at ?? $e->created_at)->filter()->min();
        if ($enrollment) {
            return $enrollment;
        }

        if ($this->viaSubscription($user, $course)) {
            $min = Subscription::where('user_id', $user->id)->where('status', 'active')->where('ends_at', '>', now())->min('starts_at');

            return $min ? Carbon::parse($min) : now();
        }

        return null;
    }

    /**
     * Ders ne zaman açılır? null = şu an açık. Önizleme dersleri hep açık.
     * Kural: available_at (sabit tarih) ve başlangıç + drip_days; ikisi de varsa geç olanı.
     */
    public function unlockAt(Lesson $lesson, ?CarbonInterface $startedAt): ?CarbonInterface
    {
        if ($lesson->is_preview) {
            return null;
        }

        $dates = array_filter([
            $lesson->available_at,
            $lesson->drip_days ? ($startedAt ?? now())->copy()->startOfDay()->addDays($lesson->drip_days) : null,
        ]);
        $at = $dates ? max($dates) : null;

        return $at && $at->isFuture() ? $at : null;
    }

    public function lessonOpen(User $user, Lesson $lesson): bool
    {
        return $this->canAccess($user, $lesson->course) && $this->unlockAt($lesson, $this->startedAt($user, $lesson->course)) === null;
    }
}
