<?php

namespace App\Services\Learning;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\QuizAttempt;
use App\Models\User;

class CourseProgress
{
    /** @return array{done: int, total: int, percent: int} */
    public function summary(User $user, Course $course): array
    {
        $total = $course->lessons()->count();
        $done = LessonProgress::where('user_id', $user->id)->whereNotNull('completed_at')->whereIn('lesson_id', $course->lessons()->select('id'))->count();

        return ['done' => $done, 'total' => $total, 'percent' => $total ? (int) floor($done * 100 / $total) : 0];
    }

    public function completeLesson(User $user, Lesson $lesson): void
    {
        LessonProgress::updateOrCreate(['user_id' => $user->id, 'lesson_id' => $lesson->id], ['completed_at' => now()]);
        $this->syncCompletion($user, $lesson->course);
    }

    public function savePosition(User $user, Lesson $lesson, int $seconds): void
    {
        LessonProgress::updateOrCreate(['user_id' => $user->id, 'lesson_id' => $lesson->id], ['position_seconds' => max(0, $seconds)]);
    }

    /** Tüm dersler bitmiş ve (varsa) tüm sınavlar geçilmişse erişim kaydına completed_at yazılır. */
    public function syncCompletion(User $user, Course $course): bool
    {
        $s = $this->summary($user, $course);
        $quizzes = $course->quizzes()->pluck('id');
        $passed = QuizAttempt::where('user_id', $user->id)->where('passed', true)->whereIn('quiz_id', $quizzes)->distinct()->count('quiz_id');
        $complete = $s['total'] > 0 && $s['done'] >= $s['total'] && $passed >= $quizzes->count();

        if ($complete) {
            $user->enrollments()->where('course_id', $course->id)->whereNull('completed_at')->update(['completed_at' => now()]);
            app(\App\Actions\Certificates\IssueCertificate::class)->handle($user, $course);
        }

        return $complete;
    }
}
