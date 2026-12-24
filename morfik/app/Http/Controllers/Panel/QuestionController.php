<?php

namespace App\Http\Controllers\Panel;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\QuestionRequest;
use App\Models\Question;
use App\Services\Learning\CourseAccess;
use Illuminate\Http\Request;

/** Panel › Soru & Cevap: öğrencinin tüm soruları ve yanıtları; erişimi olan eğitim için yeni soru. */
class QuestionController extends Controller
{
    public function index(Request $request, CourseAccess $access)
    {
        $user = $request->user();
        $courses = $access->courses($user)->load(['lessons' => fn ($l) => $l->select('lessons.id', 'lessons.course_id', 'lessons.title')]);

        return view('panel.questions', [
            'questions' => Question::where('user_id', $user->id)->with(['course', 'lesson', 'answers.user'])->latest()->paginate(15)->withQueryString(),
            'courses' => $courses,
            'lessonMap' => $courses->mapWithKeys(fn ($c) => [$c->id => $c->lessons->map(fn ($l) => ['id' => $l->id, 'title' => $l->title])->values()]),
            'selected' => $request->integer('soru') ?: null,
            'preselect' => $request->integer('egitim') ?: null,
        ]);
    }

    public function store(QuestionRequest $request)
    {
        $course = $request->course();
        $data = $request->validated();

        $question = Question::create([
            'user_id' => $request->user()->id,
            'course_id' => $course->id,
            'lesson_id' => $course->lessons()->whereKey($data['lesson_id'] ?? 0)->value('lessons.id'),
            'body' => trim($data['body']),
            'status' => ReviewStatus::Pending,
        ]);

        return redirect()->route('panel.questions', ['soru' => $question->id])->with('status', __('Sorunuz alındı. Yanıtlanınca burada ve e-postanızda görünecek.'));
    }
}
