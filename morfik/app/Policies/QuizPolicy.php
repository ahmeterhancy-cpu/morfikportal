<?php

namespace App\Policies;

use App\Models\Quiz;
use App\Models\User;

/**
 * Yönetici her sınavı, eğitmen yalnız kendi kursunun sınavını yönetir.
 * Asistan sınavları görür ve açık uçlu cevapları puanlayabilir, düzenleyemez.
 */
class QuizPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['yonetici', 'egitmen', 'asistan']);
    }

    public function view(User $user, Quiz $quiz): bool
    {
        return $user->hasAnyRole(['yonetici', 'asistan']) || $this->ownsCourse($user, $quiz);
    }

    public function update(User $user, Quiz $quiz): bool
    {
        return $user->hasRole('yonetici') || $this->ownsCourse($user, $quiz);
    }

    public function delete(User $user, Quiz $quiz): bool
    {
        return $this->update($user, $quiz);
    }

    /** Deneme puanlama / yeniden puanlama */
    public function grade(User $user, Quiz $quiz): bool
    {
        return $this->view($user, $quiz);
    }

    private function ownsCourse(User $user, Quiz $quiz): bool
    {
        return $user->hasRole('egitmen') && $quiz->course && $quiz->course->instructor_id === $user->id;
    }
}
