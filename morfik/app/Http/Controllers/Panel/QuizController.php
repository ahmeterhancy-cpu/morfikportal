<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\Learning\CourseAccess;
use App\Services\Learning\QuizGrader;
use Illuminate\Http\Request;

/** Öğrenci sınav oynatıcısı: giriş ekranı → deneme (süre sunucuda) → sonuç. */
class QuizController extends Controller
{
    public function __construct(private CourseAccess $access, private QuizGrader $grader) {}

    public function show(Request $request, Quiz $quiz)
    {
        $this->authorizeQuiz($request, $quiz);
        $user = $request->user();
        $open = $this->grader->openAttempt($quiz, $user);

        return view('panel.quizzes.show', [
            'quiz' => $quiz,
            'course' => $quiz->course,
            'questionCount' => $quiz->questions()->count(),
            'totalPoints' => $quiz->totalPoints(),
            'open' => $open,
            'finished' => $this->grader->finishedAttempts($quiz, $user),
            'best' => $this->grader->bestScore($quiz, $user),
            'passed' => $this->grader->hasPassed($quiz, $user),
            'attemptsLeft' => $this->grader->attemptsLeft($quiz, $user),
            'canStart' => $open !== null || $this->grader->canStart($quiz, $user),
        ]);
    }

    public function start(Request $request, Quiz $quiz)
    {
        $this->authorizeQuiz($request, $quiz);
        $attempt = $this->grader->start($quiz, $request->user());

        return redirect()->route('panel.quizzes.take', $attempt);
    }

    public function take(Request $request, QuizAttempt $attempt)
    {
        $quiz = $this->ownAttempt($request, $attempt);
        if ($attempt->isOpen() && $this->grader->isOverdue($attempt)) {
            $attempt = $this->grader->submit($attempt, []);
        }
        if (! $attempt->isOpen()) {
            return redirect()->route('panel.quizzes.result', $attempt);
        }

        return view('panel.quizzes.take', [
            'quiz' => $quiz,
            'course' => $quiz->course,
            'attempt' => $attempt,
            'questions' => $this->grader->orderedQuestions($quiz, $attempt),
            'secondsLeft' => $this->grader->secondsLeft($attempt),
            'attemptNo' => $quiz->attempts()->where('user_id', $attempt->user_id)->where('id', '<=', $attempt->id)->count(),
        ]);
    }

    public function submit(Request $request, QuizAttempt $attempt)
    {
        $this->ownAttempt($request, $attempt);
        $request->validate(['answers' => ['nullable', 'array', 'max:500']]);

        $attempt = $this->grader->submit($attempt, (array) $request->input('answers', []));

        return redirect()->route('panel.quizzes.result', $attempt);
    }

    public function result(Request $request, QuizAttempt $attempt)
    {
        $quiz = $this->ownAttempt($request, $attempt);
        if ($attempt->isOpen()) {
            return redirect()->route('panel.quizzes.take', $attempt);
        }
        $attempt->load('answerRows');

        return view('panel.quizzes.result', [
            'quiz' => $quiz,
            'course' => $quiz->course,
            'attempt' => $attempt,
            'questions' => $this->grader->orderedQuestions($quiz, $attempt),
            'rows' => $attempt->answerRows->keyBy('quiz_question_id'),
            'reveal' => $quiz->revealsAnswers(),
            'attemptsLeft' => $this->grader->attemptsLeft($quiz, $request->user()),
            'canRetry' => $this->grader->canStart($quiz, $request->user()),
        ]);
    }

    private function authorizeQuiz(Request $request, Quiz $quiz): void
    {
        $quiz->loadMissing('course');
        abort_unless($quiz->course && $quiz->course->hasCurriculum() && $this->access->canAccess($request->user(), $quiz->course), 403);
    }

    private function ownAttempt(Request $request, QuizAttempt $attempt): Quiz
    {
        abort_unless($attempt->user_id === $request->user()->id, 404);
        $quiz = $attempt->quiz()->with('course')->firstOrFail();
        abort_unless($quiz->course && $this->access->canAccess($request->user(), $quiz->course), 403);

        return $quiz;
    }
}
