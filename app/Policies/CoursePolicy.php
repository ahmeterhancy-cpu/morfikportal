<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

/** Yönetici her kursu, eğitmen yalnız kendi kurslarını yönetir. Asistan kurs düzenleyemez. */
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
        return $user->hasRole('yonetici') || ($user->hasRole('egitmen') && $course->instructor_id === $user->id);
    }

    public function delete(User $user, Course $course): bool
    {
        return $user->hasRole('yonetici');
    }
}
