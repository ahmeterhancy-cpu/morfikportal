<?php

namespace App\Services\Learning;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;

class QuizGrader
{
    /**
     * Tek seçimli sorular: $answers = [soru_id => seçenek_id]. Cevapsız soru yanlış sayılır.
     */
    public function grade(User $user, Quiz $quiz, array $answers): QuizAttempt
    {
        $questions = $quiz->questions()->with('options')->get();
        $correct = $questions->filter(function ($q) use ($answers) {
            $picked = (int) ($answers[$q->id] ?? 0);

            return $q->options->contains(fn ($o) => $o->id === $picked && $o->is_correct);
        })->count();

        $score = $questions->count() ? (int) floor($correct * 100 / $questions->count()) : 0;

        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id, 'user_id' => $user->id, 'score' => $score,
            'passed' => $score >= $quiz->pass_score, 'answers' => $answers, 'completed_at' => now(),
        ]);

        app(CourseProgress::class)->syncCompletion($user, $quiz->course);

        return $attempt;
    }
}
