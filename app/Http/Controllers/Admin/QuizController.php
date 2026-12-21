<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function index(Course $course)
    {
        $this->authorize('update', $course);
        abort_unless($course->type->value === 'online', 404);

        return view('admin.courses.quizzes', ['course' => $course->load(['quizzes.questions.options', 'lessons'])]);
    }

    public function store(Request $request, Course $course)
    {
        $this->authorize('update', $course);
        $data = $request->validate(['title' => ['required', 'string', 'max:200'], 'pass_score' => ['required', 'integer', 'min:1', 'max:100'], 'lesson_id' => ['nullable', 'integer']], [], ['title' => 'sınav adı', 'pass_score' => 'geçme notu']);
        $lessonId = $course->lessons()->whereKey($data['lesson_id'] ?? 0)->value('id');

        $course->quizzes()->create(['title' => $data['title'], 'pass_score' => $data['pass_score'], 'lesson_id' => $lessonId]);

        return back()->with('status', __('Sınav eklendi.'));
    }

    public function update(Request $request, Course $course, Quiz $quiz)
    {
        $this->owns($course, $quiz);
        $quiz->update($request->validate(['title' => ['required', 'string', 'max:200'], 'pass_score' => ['required', 'integer', 'min:1', 'max:100']]));

        return back()->with('status', __('Kaydedildi.'));
    }

    public function destroy(Course $course, Quiz $quiz)
    {
        $this->owns($course, $quiz);
        $quiz->delete();

        return back()->with('status', __('Sınav silindi.'));
    }

    /** Soru + seçenekler tek formda: options[] metinleri, correct = doğru seçeneğin sırası. */
    public function storeQuestion(Request $request, Course $course, Quiz $quiz)
    {
        $this->owns($course, $quiz);
        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'options' => ['required', 'array', 'min:2', 'max:8'],
            'options.*' => ['nullable', 'string', 'max:300'],
            'correct' => ['required', 'integer', 'min:0'],
        ], [], ['body' => 'soru', 'options' => 'seçenekler', 'correct' => 'doğru seçenek']);

        $options = collect($data['options'])->map(fn ($o) => trim((string) $o))->values();
        $filled = $options->filter(fn ($o) => $o !== '');
        if ($filled->count() < 2 || ! isset($options[$data['correct']]) || $options[$data['correct']] === '') {
            return back()->withErrors(['options' => __('En az iki seçenek girin ve doğru seçeneği dolu bir seçenek olarak işaretleyin.')])->withInput();
        }

        $question = $quiz->questions()->create(['body' => $data['body'], 'sort_order' => (int) $quiz->questions()->max('sort_order') + 1]);
        foreach ($options as $i => $text) {
            if ($text !== '') {
                $question->options()->create(['body' => $text, 'is_correct' => $i === (int) $data['correct']]);
            }
        }

        return back()->with('status', __('Soru eklendi.'));
    }

    public function destroyQuestion(Course $course, QuizQuestion $question)
    {
        $this->authorize('update', $course);
        abort_unless($question->quiz->course_id === $course->id, 404);
        $question->delete();

        return back()->with('status', __('Soru silindi.'));
    }

    private function owns(Course $course, Quiz $quiz): void
    {
        $this->authorize('update', $course);
        abort_unless($quiz->course_id === $course->id, 404);
    }
}
