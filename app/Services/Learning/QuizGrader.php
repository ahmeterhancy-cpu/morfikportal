<?php

namespace App\Services\Learning;

use App\Enums\QuestionType;
use App\Enums\QuizAttemptStatus;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sınav kuralları:
 *  - deneme hakkı max_attempts (null = sınırsız); devam eden deneme yeniden açılır;
 *  - süre sunucuda tutulur (expires_at); süre + GRACE_SECONDS geçtiyse gönderilen cevaplar sayılmaz;
 *  - tek/doğru-yanlış/çoklu otomatik puanlanır (çoklu: tam eşleşme, hep ya da hiç);
 *  - açık uçlu soru → pending_review, passed = false; eğitmen puanlayınca yeniden hesaplanır;
 *  - yüzde = kazanılan puan / toplam puan; geçince CourseProgress::syncCompletion.
 */
class QuizGrader
{
    /** Süre dolduktan sonra gönderime tanınan ağ payı (sn) */
    public const GRACE_SECONDS = 30;

    public function __construct(private readonly CourseProgress $progress) {}

    public function attemptsUsed(Quiz $quiz, User $user): int
    {
        return QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', $user->id)->count();
    }

    /** Kalan hak; null = sınırsız */
    public function attemptsLeft(Quiz $quiz, User $user): ?int
    {
        return $quiz->max_attempts ? max(0, $quiz->max_attempts - $this->attemptsUsed($quiz, $user)) : null;
    }

    public function hasPassed(Quiz $quiz, User $user): bool
    {
        return QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', $user->id)->where('passed', true)->exists();
    }

    /** @return Collection<int, QuizAttempt> bitmiş denemeler (yeniden eskiye) */
    public function finishedAttempts(Quiz $quiz, User $user): Collection
    {
        return QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', $user->id)
            ->where('status', '!=', QuizAttemptStatus::InProgress->value)->latest('id')->get();
    }

    public function bestScore(Quiz $quiz, User $user): ?int
    {
        $best = QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', $user->id)
            ->where('status', QuizAttemptStatus::Graded->value)->max('score');

        return $best === null ? null : (int) $best;
    }

    /** Devam eden deneme; süresi (payıyla) geçmişse kayıtlı cevapsız kapatılır. */
    public function openAttempt(Quiz $quiz, User $user): ?QuizAttempt
    {
        $attempt = QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', $user->id)
            ->where('status', QuizAttemptStatus::InProgress->value)->latest('id')->first();

        if ($attempt && $this->isOverdue($attempt)) {
            $this->submit($attempt, []);

            return null;
        }

        return $attempt;
    }

    public function canStart(Quiz $quiz, User $user): bool
    {
        $left = $this->attemptsLeft($quiz, $user);

        return $left === null || $left > 0;
    }

    public function start(Quiz $quiz, User $user): QuizAttempt
    {
        if ($quiz->questions()->count() === 0) {
            throw ValidationException::withMessages(['quiz' => __('Bu sınavda henüz soru yok.')]);
        }

        return DB::transaction(function () use ($quiz, $user) {
            // Aynı anda iki sekmede başlatmaya karşı kullanıcının denemelerini kilitle
            QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', $user->id)->lockForUpdate()->get();

            if ($open = $this->openAttempt($quiz, $user)) {
                return $open;
            }
            if (! $this->canStart($quiz, $user)) {
                throw ValidationException::withMessages(['quiz' => __('Deneme hakkınız kalmadı.')]);
            }

            return QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'user_id' => $user->id,
                'status' => QuizAttemptStatus::InProgress,
                'started_at' => now(),
                'expires_at' => $quiz->time_limit_minutes ? now()->addMinutes($quiz->time_limit_minutes) : null,
                'layout' => $this->makeLayout($quiz),
            ]);
        });
    }

    public function isOverdue(QuizAttempt $attempt): bool
    {
        return $attempt->expires_at !== null && now()->greaterThan($attempt->expires_at->copy()->addSeconds(self::GRACE_SECONDS));
    }

    /** Kalan süre (sn); süresiz denemede null */
    public function secondsLeft(QuizAttempt $attempt): ?int
    {
        return $attempt->expires_at ? max(0, (int) now()->diffInSeconds($attempt->expires_at, false)) : null;
    }

    /** Denemenin sabit soru/seçenek sırası (karıştırma başlangıçta bir kez yapılır). */
    private function makeLayout(Quiz $quiz): array
    {
        $questions = $quiz->sortedQuestions();
        $ids = $questions->pluck('id')->all();
        if ($quiz->shuffle_questions) {
            shuffle($ids);
        }

        $options = [];
        foreach ($questions as $q) {
            $optionIds = $q->options->pluck('id')->all();
            // Doğru/Yanlış sırası anlamlı; karıştırılmaz
            if ($quiz->shuffle_options && $q->type !== QuestionType::TrueFalse) {
                shuffle($optionIds);
            }
            $options[$q->id] = $optionIds;
        }

        return ['questions' => $ids, 'options' => $options];
    }

    /**
     * Denemenin sorusu sırasıyla. Deneme yoksa sınavın kendi sırası. Sonradan eklenen sorular sona,
     * silinenler atlanır.
     *
     * @return Collection<int, QuizQuestion>
     */
    public function orderedQuestions(Quiz $quiz, ?QuizAttempt $attempt = null): Collection
    {
        $questions = $quiz->sortedQuestions();
        $layout = $attempt?->layout;
        if (! $layout) {
            return $questions->values();
        }

        $position = array_flip(array_map('intval', $layout['questions'] ?? []));
        $sorted = $questions->sortBy(fn ($q) => isset($position[$q->id]) ? $position[$q->id] : 100000 + $q->sort_order)->values();

        return $sorted->each(function (QuizQuestion $q) use ($layout) {
            $order = array_flip(array_map('intval', $layout['options'][$q->id] ?? $layout['options'][(string) $q->id] ?? []));
            if ($order) {
                $q->setRelation('options', $q->options->sortBy(fn ($o) => $order[$o->id] ?? PHP_INT_MAX)->values());
            }
        });
    }

    /**
     * Tek soru puanı.
     *
     * @param  array<int>|int|string|null  $answer  seçenek id(leri) veya açık uçlu metin
     * @return array{is_correct: ?bool, points: ?int, selected: list<int>, text: ?string}
     */
    public function gradeQuestion(QuizQuestion $question, mixed $answer): array
    {
        if ($question->type === QuestionType::Open) {
            $text = is_string($answer) ? trim(mb_substr($answer, 0, 10000)) : '';

            // Boş açık uçlu cevap değerlendirme beklemez: 0 puan
            return $text === ''
                ? ['is_correct' => false, 'points' => 0, 'selected' => [], 'text' => null]
                : ['is_correct' => null, 'points' => null, 'selected' => [], 'text' => $text];
        }

        return $this->gradeSelection($question, is_array($answer) ? $answer : ($answer === null || $answer === '' ? [] : [$answer]));
    }

    /** @param  array<int|string>  $picked */
    private function gradeSelection(QuizQuestion $question, array $picked): array
    {
        $validIds = $question->options->pluck('id')->map(fn ($v) => (int) $v)->all();
        $selected = collect($picked)->filter(fn ($v) => is_scalar($v))->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => in_array($v, $validIds, true))->unique()->sort()->values();
        if ($question->type !== QuestionType::Multiple) {
            $selected = $selected->take(1);
        }

        $correct = $question->options->where('is_correct', true)->pluck('id')->map(fn ($v) => (int) $v)->sort()->values();
        $isCorrect = $selected->isNotEmpty() && $selected->all() === $correct->all();

        return ['is_correct' => $isCorrect, 'points' => $isCorrect ? (int) $question->points : 0, 'selected' => $selected->all(), 'text' => null];
    }

    /**
     * Denemeyi puanlar ve kapatır. Süre (payıyla) geçmişse gelen cevaplar sayılmaz.
     *
     * @param  array<int|string, mixed>  $answers  [soru_id => cevap]
     */
    public function submit(QuizAttempt $attempt, array $answers): QuizAttempt
    {
        $attempt = DB::transaction(function () use ($attempt, $answers) {
            $attempt = QuizAttempt::lockForUpdate()->findOrFail($attempt->id);
            if (! $attempt->isOpen()) {
                return $attempt; // çift gönderim
            }
            if ($this->isOverdue($attempt)) {
                $answers = [];
            }

            $questions = $attempt->quiz->questions()->with('options')->get();
            $raw = [];
            foreach ($questions as $question) {
                $result = $this->gradeQuestion($question, $answers[$question->id] ?? $answers[(string) $question->id] ?? null);
                $raw[$question->id] = $question->type === QuestionType::Open ? $result['text'] : $result['selected'];

                QuizAnswer::updateOrCreate(['quiz_attempt_id' => $attempt->id, 'quiz_question_id' => $question->id], [
                    'selected_option_ids' => $result['selected'] ?: null,
                    'text_answer' => $result['text'],
                    'is_correct' => $result['is_correct'],
                    'points_awarded' => $result['points'],
                ]);
            }

            $attempt->fill(['answers' => $raw, 'completed_at' => now()]);

            return $this->applyTotals($attempt);
        });

        return $this->afterGrading($attempt);
    }

    /**
     * Açık uçlu (veya herhangi bir) cevaba eğitmen puanı. $points [cevap_id => puan], $feedback [cevap_id => metin].
     */
    public function review(QuizAttempt $attempt, array $points, array $feedback, User $grader, ?string $overall = null): QuizAttempt
    {
        abort_if($attempt->isOpen(), 422);

        $attempt = DB::transaction(function () use ($attempt, $points, $feedback, $grader, $overall) {
            $attempt = QuizAttempt::lockForUpdate()->findOrFail($attempt->id);
            $rows = $attempt->answerRows()->with('question')->get();

            foreach ($rows as $row) {
                if (! $row->question) {
                    continue;
                }
                $changes = [];
                if (array_key_exists($row->id, $points) && $points[$row->id] !== null && $points[$row->id] !== '') {
                    $awarded = max(0, min((int) $points[$row->id], (int) $row->question->points));
                    $changes['points_awarded'] = $awarded;
                    $changes['is_correct'] = $awarded >= (int) $row->question->points;
                }
                if (array_key_exists($row->id, $feedback)) {
                    $changes['feedback'] = filled($feedback[$row->id]) ? mb_substr(trim((string) $feedback[$row->id]), 0, 2000) : null;
                }
                if ($changes) {
                    $row->update($changes);
                }
            }

            $attempt->fill(['feedback' => filled($overall) ? mb_substr(trim($overall), 0, 2000) : null, 'graded_by' => $grader->id, 'graded_at' => now()]);

            return $this->applyTotals($attempt);
        });

        return $this->afterGrading($attempt);
    }

    /** Seçenekli cevapları güncel cevap anahtarına göre yeniden puanlar (açık uçlu puanlar korunur). */
    public function regrade(QuizAttempt $attempt): QuizAttempt
    {
        abort_if($attempt->isOpen(), 422);

        $attempt = DB::transaction(function () use ($attempt) {
            $attempt = QuizAttempt::lockForUpdate()->findOrFail($attempt->id);
            foreach ($attempt->answerRows()->with('question.options')->get() as $row) {
                if ($row->question && $row->question->type !== QuestionType::Open) {
                    $result = $this->gradeSelection($row->question, $row->selected_option_ids ?? []);
                    $row->update(['is_correct' => $result['is_correct'], 'points_awarded' => $result['points']]);
                }
            }

            return $this->applyTotals($attempt);
        });

        return $this->afterGrading($attempt);
    }

    /** Puan toplamı, yüzde, durum ve geçme bilgisini cevap satırlarından hesaplayıp kaydeder. */
    private function applyTotals(QuizAttempt $attempt): QuizAttempt
    {
        $rows = $attempt->answerRows()->with('question:id,points')->get()->filter(fn ($r) => $r->question);
        $total = (int) $rows->sum(fn ($r) => $r->question->points);
        $earned = (int) $rows->sum(fn ($r) => (int) $r->points_awarded);
        $pending = $rows->contains(fn ($r) => $r->points_awarded === null);
        $score = $total > 0 ? (int) floor($earned * 100 / $total) : 0;
        $passScore = (int) $attempt->quiz->pass_score;

        $attempt->fill([
            'points_earned' => $earned,
            'points_total' => $total,
            'score' => min(100, $score),
            'status' => $pending ? QuizAttemptStatus::PendingReview : QuizAttemptStatus::Graded,
            'passed' => ! $pending && $score >= $passScore,
        ])->save();

        return $attempt;
    }

    private function afterGrading(QuizAttempt $attempt): QuizAttempt
    {
        $attempt->loadMissing('quiz.course', 'user');
        if ($attempt->passed && $attempt->quiz->course) {
            $this->progress->syncCompletion($attempt->user, $attempt->quiz->course);
        }

        return $attempt;
    }

    /**
     * Eski tek adımlı gönderim (POST /panel/sinavlar/{quiz}) için: başlat + hemen gönder.
     * Deneme hakkı kuralı geçerlidir.
     */
    public function grade(User $user, Quiz $quiz, array $answers): QuizAttempt
    {
        return $this->submit($this->start($quiz, $user), $answers);
    }

    /**
     * Soru bazlı istatistik: [soru_id => ['answered' => n, 'correct' => n, 'rate' => ?int]]
     *
     * @return array<int, array{answered: int, correct: int, rate: ?int}>
     */
    public function questionStats(Quiz $quiz): array
    {
        $rows = QuizAnswer::query()
            ->whereIn('quiz_question_id', $quiz->questions()->reorder()->select('id'))
            ->whereHas('attempt', fn ($a) => $a->where('status', '!=', QuizAttemptStatus::InProgress->value))
            ->whereNotNull('points_awarded')
            ->selectRaw('quiz_question_id, count(*) as answered, sum(case when is_correct = 1 then 1 else 0 end) as correct')
            ->groupBy('quiz_question_id')->get();

        return $rows->mapWithKeys(fn ($r) => [(int) $r->quiz_question_id => [
            'answered' => (int) $r->answered,
            'correct' => (int) $r->correct,
            'rate' => $r->answered ? (int) round($r->correct * 100 / $r->answered) : null,
        ]])->all();
    }
}
