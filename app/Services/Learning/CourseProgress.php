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
        LessonProgress::updateOrCreate(['user_id' => $user->id, 'lesson_id' => $lesson->id], ['completed_at' => now(), 'last_viewed_at' => now()]);
        $this->syncCompletion($user, $lesson->course);
    }

    /** Video %90 izlenince ders kendiliğinden tamamlanır. */
    public const AUTO_COMPLETE_RATIO = 0.9;

    public function uncompleteLesson(User $user, Lesson $lesson): void
    {
        LessonProgress::where('user_id', $user->id)->where('lesson_id', $lesson->id)->update(['completed_at' => null]);
    }

    /**
     * Oynatıcı konumu. Süre (dersin kayıtlı süresi, yoksa oynatıcının bildirdiği) biliniyorsa
     * konum %90'ı geçince ders tamamlanır. Dönüş: bu çağrıda tamamlandıysa true.
     */
    public function savePosition(User $user, Lesson $lesson, int $seconds, ?int $duration = null): bool
    {
        $seconds = max(0, $seconds);
        $progress = LessonProgress::updateOrCreate(['user_id' => $user->id, 'lesson_id' => $lesson->id], ['position_seconds' => $seconds, 'last_viewed_at' => now()]);

        $total = $lesson->duration_seconds > 0 ? $lesson->duration_seconds : (int) $duration;
        if ($progress->completed_at === null && $total > 0 && $seconds >= $total * self::AUTO_COMPLETE_RATIO) {
            $this->completeLesson($user, $lesson);

            return true;
        }

        return false;
    }

    public function touchViewed(User $user, Lesson $lesson): LessonProgress
    {
        $progress = LessonProgress::firstOrNew(['user_id' => $user->id, 'lesson_id' => $lesson->id]);
        $progress->last_viewed_at = now();
        $progress->save();

        return $progress;
    }

    /** Kaldığın yerden devam: kursta en son görüntülenen ders. */
    public function lastViewedLessonId(User $user, Course $course): ?int
    {
        return LessonProgress::where('user_id', $user->id)->whereNotNull('last_viewed_at')
            ->whereIn('lesson_id', $course->lessons()->select('id'))->orderByDesc('last_viewed_at')->orderByDesc('id')->value('lesson_id');
    }

    /** Bitmemiş derslerin toplam süresi (saniye). */
    public function remainingSeconds(User $user, Course $course): int
    {
        $done = LessonProgress::where('user_id', $user->id)->whereNotNull('completed_at')->select('lesson_id');

        return (int) $course->lessons()->whereNotIn('id', $done)->sum('duration_seconds');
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
