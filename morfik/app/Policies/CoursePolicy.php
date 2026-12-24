<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

/** Yönetici her kursu, eğitmen yalnız eğitmenlerinden biri olduğu kursları yönetir. Asistan kurs düzenleyemez. */
class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['yonetici', 'egitmen', 'asistan']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['yonetici', 'egitmen']);
    }

    public function update(User $user, Course $course): bool
    {
        return $user->hasRole('yonetici') || ($user->hasRole('egitmen') && $course->hasInstructor($user));
    }

    /** Yayında olmayan (taslak, planlı, arşiv) kursun site sayfasını "Taslak önizleme" ile görme. */
    public function preview(User $user, Course $course): bool
    {
        return $user->hasAnyRole(['yonetici', 'asistan']) || ($user->hasRole('egitmen') && $course->hasInstructor($user));
    }

    public function delete(User $user, Course $course): bool
    {
        return $user->hasRole('yonetici');
    }

    /** Yoklama ve katılımcı listesi: yönetici ve asistan her etkinlikte, eğitmen kendi etkinliğinde. */
    public function attend(User $user, Course $course): bool
    {
        return $user->hasAnyRole(['yonetici', 'asistan']) || ($user->hasRole('egitmen') && $course->hasInstructor($user));
    }
}
