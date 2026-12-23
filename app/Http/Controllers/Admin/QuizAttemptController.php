<?php

namespace App\Http\Controllers\Admin;

use App\Enums\QuizAttemptStatus;
use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\Learning\QuizGrader;
use Illuminate\Http\Request;

/** Sınav denemeleri: liste + soru istatistiği, deneme inceleme, açık uçlu puanlama, yeniden puanlama. */
class QuizAttemptController extends Controller
{
    public function __construct(private QuizGrader $grader) {}

    public function index(Request $request, Quiz $quiz)
    {
        $this->authorize('view', $quiz);
        $quiz->load('course:id,title,instructor_id');
        $search = trim((string) $request->query('q'));
        $status = QuizAttemptStatus::tryFrom((string) $request->query('durum'));

        $base = $quiz->attempts()->where('status', '!=', QuizAttemptStatus::InProgress->value);
        $attempts = $quiz->attempts()->with('user:id,name,email')
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->when($search !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.quizzes.attempts', [
            'quiz' => $quiz,
            'attempts' => $attempts,
            'questions' => $quiz->sortedQuestions(),
            'stats' => $this->grader->questionStats($quiz),
            'summary' => [
                'finished' => (clone $base)->count(),
                'students' => (clone $base)->distinct()->count('user_id'),
                'avg' => (clone $base)->where('status', QuizAttemptStatus::Graded->value)->avg('score'),
                'passed' => (clone $base)->where('passed', true)->count(),
                'pending' => (clone $base)->where('status', QuizAttemptStatus::PendingReview->value)->count(),
            ],
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(QuizAttempt $attempt)
    {
        $quiz = $attempt->quiz()->with('course:id,title,instructor_id')->firstOrFail();
        $this->authorize('view', $quiz);
        $attempt->load(['user:id,name,email', 'grader:id,name', 'answerRows']);

        return view('admin.quizzes.attempt', [
            'quiz' => $quiz,
            'attempt' => $attempt,
            'questions' => $this->grader->orderedQuestions($quiz, $attempt),
            'rows' => $attempt->answerRows->keyBy('quiz_question_id'),
        ]);
    }

    public function grade(Request $request, QuizAttempt $attempt)
    {
        $this->authorize('grade', $attempt->quiz);
        abort_if($attempt->isOpen(), 422);
        $data = $request->validate([
            'points' => ['nullable', 'array'],
            'points.*' => ['nullable', 'integer', 'min:0', 'max:100'],
            'feedback' => ['nullable', 'array'],
            'feedback.*' => ['nullable', 'string', 'max:2000'],
            'overall' => ['nullable', 'string', 'max:2000'],
        ], [], ['points.*' => __('puan'), 'feedback.*' => __('geri bildirim')]);

        $attempt = $this->grader->review($attempt, $data['points'] ?? [], $data['feedback'] ?? [], $request->user(), $data['overall'] ?? null);

        return back()->with('status', $attempt->isPending()
            ? __('Kaydedildi. Puanlanmamış cevap var.')
            : __('Puanlandı: %:score · :result', ['score' => $attempt->score, 'result' => $attempt->passed ? __('Geçti') : __('Kaldı')]));
    }

    public function regrade(QuizAttempt $attempt)
    {
        $this->authorize('grade', $attempt->quiz);
        $attempt = $this->grader->regrade($attempt);

        return back()->with('status', __('Yeniden puanlandı: %:score', ['score' => $attempt->score]));
    }

    /** Sınavın tüm bitmiş denemelerini güncel cevap anahtarıyla yeniden puanlar. */
    public function regradeAll(Quiz $quiz)
    {
        $this->authorize('update', $quiz);
        $count = 0;
        $quiz->attempts()->where('status', '!=', QuizAttemptStatus::InProgress->value)->each(function (QuizAttempt $a) use (&$count) {
            $this->grader->regrade($a);
            $count++;
        });

        return back()->with('status', __(':n deneme yeniden puanlandı.', ['n' => $count]));
    }
}
