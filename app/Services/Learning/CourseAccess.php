<?php

namespace App\Services\Learning;

use App\Models\Course;
use App\Models\Subscription;
use App\Models\User;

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
                ? Course::published()->where('type', 'online')->pluck('id')
                : $plans->flatMap(fn ($p) => $p->courses->pluck('id'));
        }

        return Course::published()->where('type', 'online')->whereIn('id', $purchased->merge($subscribed)->unique())->get();
    }
}
