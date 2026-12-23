<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Services\Learning\CourseAccess;
use App\Services\Learning\CourseProgress;
use App\Services\Learning\QuizGrader;
use App\Services\Video\VideoManager;
use Illuminate\Http\Request;

class LearningController extends Controller
{
    public function __construct(private CourseAccess $access, private CourseProgress $progress) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $courses = $this->access->courses($user)->map(function ($course) use ($user) {
            $course->progress = $this->progress->summary($user, $course);

            return $course;
        });

        return view('panel.courses', ['courses' => $courses]);
    }

    /** Kurs oynatıcı: ?ders=<id> ile ders seçilir; yoksa ilk bitmemiş ders. */
    public function watch(Request $request, string $slug, VideoManager $video)
    {
        $user = $request->user();
        $course = Course::published()->where('slug', $slug)->where('type', 'online')->with(['sections.lessons' => fn ($l) => $l->orderBy('sort_order'), 'quizzes.questions.options', 'lessons.attachments'])->firstOrFail();
        abort_unless($this->access->canAccess($user, $course), 403);

        $done = LessonProgress::where('user_id', $user->id)->whereNotNull('completed_at')->pluck('lesson_id')->all();
        $lessons = $course->lessons->sortBy('sort_order')->values();
        $current = $lessons->firstWhere('id', (int) $request->query('ders'))
            ?? $lessons->first(fn ($l) => ! in_array($l->id, $done, true))
            ?? $lessons->first();

        $position = $current ? (int) LessonProgress::where('user_id', $user->id)->where('lesson_id', $current->id)->value('position_seconds') : 0;

        return view('panel.watch', [
            'course' => $course, 'lesson' => $current, 'lessons' => $lessons, 'done' => $done,
            'embed' => $current ? $video->embedUrl($current) : null, 'position' => $position,
            'summary' => $this->progress->summary($user, $course),
            'attempts' => \App\Models\QuizAttempt::where('user_id', $user->id)->whereIn('quiz_id', $course->quizzes->pluck('id'))->latest('id')->get()->groupBy('quiz_id'),
        ]);
    }

    public function complete(Request $request, int $lesson)
    {
        $lesson = Lesson::with('course')->findOrFail($lesson);
        abort_unless($this->access->canAccess($request->user(), $lesson->course), 403);

        $this->progress->completeLesson($request->user(), $lesson);

        return $request->wantsJson()
            ? response()->json(['ok' => true] + $this->progress->summary($request->user(), $lesson->course))
            : back()->with('status', __('Ders tamamlandı olarak işaretlendi.'));
    }

    public function position(Request $request, int $lesson)
    {
        $lesson = Lesson::with('course')->findOrFail($lesson);
        abort_unless($this->access->canAccess($request->user(), $lesson->course), 403);

        $this->progress->savePosition($request->user(), $lesson, (int) $request->input('seconds', 0));

        return response()->json(['ok' => true]);
    }

    public function quiz(Request $request, int $quiz, QuizGrader $grader)
    {
        $quiz = Quiz::with('course')->findOrFail($quiz);
        abort_unless($this->access->canAccess($request->user(), $quiz->course), 403);

        $attempt = $grader->grade($request->user(), $quiz, (array) $request->input('answers', []));

        return back()->with($attempt->passed ? 'status' : 'quiz_failed', $attempt->passed
            ? __('Sınavı geçtiniz: %:score', ['score' => $attempt->score])
            : __('Sınavdan %:score aldınız, geçme notu %:pass. Tekrar deneyebilirsiniz.', ['score' => $attempt->score, 'pass' => $quiz->pass_score]));
    }

    /** Önizleme dersi: giriş gerekmez; yalnız is_preview dersler. */
    public function preview(string $slug, int $lesson, VideoManager $video)
    {
        $course = Course::published()->where('slug', $slug)->where('type', 'online')->firstOrFail();
        $lesson = $course->lessons()->where('is_preview', true)->findOrFail($lesson);

        return view('site.courses.preview', ['course' => $course, 'lesson' => $lesson, 'embed' => $video->embedUrl($lesson)]);
    }
}
