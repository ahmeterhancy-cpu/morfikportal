<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Quizzes\SaveQuizQuestion;
use App\Enums\QuizAttemptStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\QuizQuestionRequest;
use App\Http\Requests\Admin\QuizRequest;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Http\Request;

/**
 * Sınavlar: genel liste (/yonetim/sinavlar), sınav düzenleyici (ayarlar + sorular + sıralama + kopyalama)
 * ve kursun Sınavlar sekmesi (eski kurs kapsamlı rotalar korunur).
 */
class QuizController extends Controller
{
    public function __construct(private SaveQuizQuestion $saver) {}

    /* ---------- Genel liste ---------- */

    public function list(Request $request)
    {
        $this->authorize('viewAny', Quiz::class);
        $user = $request->user();
        $search = trim((string) $request->query('q'));

        $quizzes = Quiz::visibleTo($user)
            ->with('course:id,title,instructor_id')
            ->withCount(['questions',
                'attempts as finished_count' => fn ($a) => $a->where('status', '!=', QuizAttemptStatus::InProgress->value),
                'attempts as pending_count' => fn ($a) => $a->where('status', QuizAttemptStatus::PendingReview->value)])
            ->withAvg(['attempts as avg_score' => fn ($a) => $a->where('status', QuizAttemptStatus::Graded->value)], 'score')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$search}%")
                ->orWhereHas('course', fn ($c) => $c->where('title', 'like', "%{$search}%"))))
            ->when($request->query('kurs'), fn ($q, $id) => $q->where('course_id', (int) $id))
            ->when($request->query('durum') === 'bekleyen', fn ($q) => $q->whereHas('attempts', fn ($a) => $a->where('status', QuizAttemptStatus::PendingReview->value)))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.quizzes.index', ['quizzes' => $quizzes, 'courses' => $this->manageableCourses($request), 'search' => $search]);
    }

    public function storeGlobal(QuizRequest $request)
    {
        $course = Course::findOrFail($request->integer('course_id'));
        $this->authorize('update', $course);
        abort_unless($course->hasCurriculum(), 422);

        $quiz = $course->quizzes()->create($request->settings($course));

        return redirect()->route('admin.quizzes.edit', $quiz)->with('status', __('Sınav oluşturuldu.'));
    }

    /* ---------- Düzenleyici ---------- */

    public function edit(Request $request, Quiz $quiz)
    {
        $this->authorize('update', $quiz);
        $quiz->load('course.lessons');
        $sources = Quiz::visibleTo($request->user())->whereKeyNot($quiz->id)->withCount('questions')->with('course:id,title')
            ->when(! $request->user()->hasRole('yonetici'), fn ($q) => $q->whereHas('course', fn ($c) => $c->where('instructor_id', $request->user()->id)))
            ->whereHas('questions')->orderBy('title')->get();
        $source = $request->query('kaynak') ? $sources->firstWhere('id', (int) $request->query('kaynak')) : null;

        return view('admin.quizzes.edit', [
            'quiz' => $quiz,
            'course' => $quiz->course,
            'questions' => $quiz->sortedQuestions(),
            'sources' => $sources,
            'source' => $source,
            'sourceQuestions' => $source?->sortedQuestions() ?? collect(),
        ]);
    }

    public function save(QuizRequest $request, Quiz $quiz)
    {
        $this->authorize('update', $quiz);
        $quiz->update($request->settings($quiz->course));

        return back()->with('status', __('Sınav ayarları kaydedildi.'));
    }

    public function remove(Quiz $quiz)
    {
        $this->authorize('delete', $quiz);
        $quiz->delete();

        return redirect()->route('admin.quizzes.index')->with('status', __('Sınav silindi.'));
    }

    public function addQuestion(QuizQuestionRequest $request, Quiz $quiz)
    {
        $this->authorize('update', $quiz);
        $this->saver->handle($quiz, $this->questionData($request), $request->optionRows());

        return back()->with('status', __('Soru eklendi.'));
    }

    public function updateQuestion(QuizQuestionRequest $request, Quiz $quiz, QuizQuestion $question)
    {
        $this->authorize('update', $quiz);
        abort_unless($question->quiz_id === $quiz->id, 404);
        $this->saver->handle($quiz, $this->questionData($request), $request->optionRows(), $question);

        return back()->with('status', __('Soru güncellendi.'));
    }

    public function deleteQuestion(Quiz $quiz, QuizQuestion $question)
    {
        $this->authorize('update', $quiz);
        abort_unless($question->quiz_id === $quiz->id, 404);
        $question->delete();

        return back()->with('status', __('Soru silindi.'));
    }

    /** Sürükle-bırak / yukarı-aşağı: { ids: [soru_id, ...] } yeni sırayla. */
    public function reorder(Request $request, Quiz $quiz)
    {
        $this->authorize('update', $quiz);
        $ids = collect($request->validate(['ids' => ['required', 'array', 'max:500'], 'ids.*' => ['integer']])['ids'])->map(fn ($v) => (int) $v);
        $own = $quiz->questions()->pluck('id');
        abort_if($ids->diff($own)->isNotEmpty(), 422);

        foreach ($ids->values() as $i => $id) {
            QuizQuestion::whereKey($id)->update(['sort_order' => $i + 1]);
        }

        return $request->wantsJson() ? response()->json(['ok' => true]) : back()->with('status', __('Sıra kaydedildi.'));
    }

    /** Soru bankası: aynı yönetici/eğitmenin başka sınavından seçili soruları kopyalar. */
    public function copyQuestions(Request $request, Quiz $quiz)
    {
        $this->authorize('update', $quiz);
        $data = $request->validate([
            'source_quiz_id' => ['required', 'integer'],
            'question_ids' => ['required', 'array', 'min:1', 'max:200'],
            'question_ids.*' => ['integer'],
        ], [], ['question_ids' => __('sorular')]);

        $source = Quiz::with('course')->findOrFail($data['source_quiz_id']);
        $this->authorize('update', $source);
        $questions = $source->questions()->whereIn('id', $data['question_ids'])->orderBy('sort_order')->orderBy('id')->get();
        $count = $this->saver->copy($quiz, $questions);

        return redirect()->route('admin.quizzes.edit', $quiz)->with('status', __(':n soru kopyalandı.', ['n' => $count]));
    }

    /* ---------- Kursun Sınavlar sekmesi (kurs kapsamlı rotalar) ---------- */

    public function index(Course $course)
    {
        $this->authorize('update', $course);
        abort_unless($course->hasCurriculum(), 404);

        $course->load(['lessons', 'quizzes' => fn ($q) => $q->withCount(['questions',
            'attempts as pending_count' => fn ($a) => $a->where('status', QuizAttemptStatus::PendingReview->value)])
            ->with(['questions' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])]);

        return view('admin.courses.quizzes', ['course' => $course]);
    }

    public function store(QuizRequest $request, Course $course)
    {
        $this->authorize('update', $course);
        abort_unless($course->hasCurriculum(), 404);
        $quiz = $course->quizzes()->create($request->settings($course));

        return redirect()->route('admin.quizzes.edit', $quiz)->with('status', __('Sınav eklendi.'));
    }

    public function update(QuizRequest $request, Course $course, Quiz $quiz)
    {
        $this->owns($course, $quiz);
        $quiz->update($request->settings($course));

        return back()->with('status', __('Kaydedildi.'));
    }

    public function destroy(Course $course, Quiz $quiz)
    {
        $this->owns($course, $quiz);
        $quiz->delete();

        return back()->with('status', __('Sınav silindi.'));
    }

    public function storeQuestion(QuizQuestionRequest $request, Course $course, Quiz $quiz)
    {
        $this->owns($course, $quiz);
        $this->saver->handle($quiz, $this->questionData($request), $request->optionRows());

        return back()->with('status', __('Soru eklendi.'));
    }

    public function destroyQuestion(Course $course, QuizQuestion $question)
    {
        $this->authorize('update', $course);
        abort_unless($question->quiz->course_id === $course->id, 404);
        $question->delete();

        return back()->with('status', __('Soru silindi.'));
    }

    /* ---------- Yardımcılar ---------- */

    private function questionData(QuizQuestionRequest $request): array
    {
        return [
            'type' => $request->questionType(),
            'body' => $request->validated('body'),
            'points' => (int) $request->validated('points'),
            'explanation' => $request->validated('explanation') ?: null,
        ];
    }

    /** Sınav eklenebilecek online kurslar (yönetici: tümü, eğitmen: kendi kursları). */
    private function manageableCourses(Request $request)
    {
        $user = $request->user();
        if (! $user->hasAnyRole(['yonetici', 'egitmen'])) {
            return collect();
        }

        return Course::whereIn('type', \App\Enums\CourseType::curriculumValues())
            ->when(! $user->hasRole('yonetici'), fn ($q) => $q->where('instructor_id', $user->id))
            ->orderBy('title')->pluck('title', 'id');
    }

    private function owns(Course $course, Quiz $quiz): void
    {
        $this->authorize('update', $course);
        abort_unless($quiz->course_id === $course->id, 404);
    }
}
