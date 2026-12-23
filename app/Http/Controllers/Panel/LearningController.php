<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Enums\ReviewStatus;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\LessonNote;
use App\Models\LessonProgress;
use App\Models\Question;
use App\Models\Quiz;
use App\Services\Learning\CourseAccess;
use App\Services\Learning\CourseOutline;
use App\Services\Learning\CourseProgress;
use App\Services\Learning\QuizGrader;
use App\Services\Video\VideoManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LearningController extends Controller
{
    public function __construct(private CourseAccess $access, private CourseProgress $progress) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $courses = $this->access->courses($user)->map(function ($course) use ($user) {
            $course->progress = $this->progress->summary($user, $course);
            $course->resume_lesson_id = $this->progress->lastViewedLessonId($user, $course);
            $course->remaining_seconds = $this->progress->remainingSeconds($user, $course);

            return $course;
        });

        return view('panel.courses', ['courses' => $courses]);
    }

    /**
     * Kurs oynatıcı: ?ders=<id> ile ders seçilir; yoksa ilk açık ve bitmemiş ders.
     * Kilitli (kademeli açılış) ders açılamaz: 403 + açılış tarihi. ?t=<sn> başlangıç anını ezer.
     */
    public function watch(Request $request, string $slug, VideoManager $video, CourseOutline $outline)
    {
        $user = $request->user();
        $course = Course::published()->where('slug', $slug)->where('type', 'online')->with(['sections', 'lessons.attachments', 'quizzes.questions.options'])->firstOrFail();
        abort_unless($this->access->canAccess($user, $course), 403);

        $progress = LessonProgress::where('user_id', $user->id)->whereIn('lesson_id', $course->lessons->pluck('id'))->get()->keyBy('lesson_id');
        $done = $progress->filter(fn ($p) => $p->completed_at !== null)->keys()->map(fn ($k) => (int) $k)->all();
        $states = $outline->states($user, $course, $done);

        $requested = $request->filled('ders') ? $states->first(fn ($s) => $s['lesson']->id === (int) $request->query('ders')) : null;
        if ($requested && $requested['unlock_at']) {
            return response()->view('panel.lesson-locked', ['course' => $course, 'lesson' => $requested['lesson'], 'unlockAt' => $requested['unlock_at']], 403);
        }
        $current = $requested['lesson']
            ?? $states->first(fn ($s) => ! $s['unlock_at'] && ! $s['done'])['lesson']
            ?? $states->first(fn ($s) => ! $s['unlock_at'])['lesson']
            ?? null;

        $position = 0;
        $embed = null;
        if ($current) {
            $this->progress->touchViewed($user, $current);
            $saved = (int) ($progress[$current->id]->position_seconds ?? 0);
            $total = $current->duration_seconds;
            $position = $request->filled('t') ? max(0, (int) $request->query('t')) : ($total > 0 && $saved >= $total * CourseProgress::AUTO_COMPLETE_RATIO ? 0 : $saved);
            if ($current->isVideo()) {
                $embed = $video->embedUrl($current, $position);
                if ($embed && $video->providerName($current) === 'youtube') {
                    $embed .= '&origin='.rawurlencode($request->getSchemeAndHttpHost());
                }
            }
        }

        return view('panel.watch', [
            'course' => $course, 'lesson' => $current, 'lessons' => $states->pluck('lesson'), 'done' => $done,
            'states' => $states, 'outline' => $outline->grouped($course, $states),
            'prev' => $current ? $outline->neighbour($states, $current->id, -1) : null,
            'next' => $current ? $outline->neighbour($states, $current->id, 1) : null,
            'embed' => $embed, 'position' => $position, 'provider' => $current ? $video->providerName($current) : null,
            'summary' => $this->progress->summary($user, $course),
            'remaining' => $this->progress->remainingSeconds($user, $course),
            'notes' => $current ? LessonNote::where('user_id', $user->id)->where('lesson_id', $current->id)->orderByRaw('position_seconds is null')->orderBy('position_seconds')->orderBy('id')->get() : collect(),
            'questions' => $current ? Question::with(['user', 'answers.user'])->where('lesson_id', $current->id)
                ->where(fn ($q) => $q->where('status', ReviewStatus::Approved)->orWhere('user_id', $user->id))->latest()->limit(30)->get() : collect(),
            'attempts' => \App\Models\QuizAttempt::where('user_id', $user->id)->whereIn('quiz_id', $course->quizzes->pluck('id'))->latest('id')->get()->groupBy('quiz_id'),
        ]);
    }

    public function complete(Request $request, int $lesson)
    {
        $lesson = $this->openLesson($request, $lesson);
        $this->progress->completeLesson($request->user(), $lesson);

        return $request->wantsJson()
            ? response()->json(['ok' => true] + $this->progress->summary($request->user(), $lesson->course))
            : back()->with('status', __('Ders tamamlandı olarak işaretlendi.'));
    }

    public function uncomplete(Request $request, int $lesson)
    {
        $lesson = $this->openLesson($request, $lesson);
        $this->progress->uncompleteLesson($request->user(), $lesson);

        return $request->wantsJson()
            ? response()->json(['ok' => true] + $this->progress->summary($request->user(), $lesson->course))
            : back()->with('status', __('Ders tamamlanmadı olarak işaretlendi.'));
    }

    /** Oynatıcı konum bildirimi; %90'da otomatik tamamlama. */
    public function position(Request $request, int $lesson)
    {
        $lesson = $this->openLesson($request, $lesson);
        $data = $request->validate(['seconds' => ['required', 'integer', 'min:0', 'max:86400'], 'duration' => ['nullable', 'integer', 'min:0', 'max:86400']]);

        $completed = $this->progress->savePosition($request->user(), $lesson, (int) $data['seconds'], isset($data['duration']) ? (int) $data['duration'] : null);

        return response()->json(['ok' => true, 'completed' => $completed] + $this->progress->summary($request->user(), $lesson->course));
    }

    /** Öğrenci ders eki indirme: kursa erişim + ders açık olmalı. Private disk. */
    public function attachment(Request $request, int $lesson, LessonAttachment $attachment)
    {
        abort_unless($attachment->lesson_id === $lesson, 404);
        $lesson = $this->openLesson($request, $lesson);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        $ext = pathinfo($attachment->path, PATHINFO_EXTENSION);
        $name = str_ends_with(mb_strtolower($attachment->title), '.'.mb_strtolower($ext)) ? $attachment->title : $attachment->title.'.'.$ext;

        return Storage::disk('local')->download($attachment->path, $name);
    }

    /** Erişim ve kilit denetimi yapılmış ders. */
    private function openLesson(Request $request, int $id): Lesson
    {
        $lesson = Lesson::with('course')->findOrFail($id);
        abort_unless($this->access->canAccess($request->user(), $lesson->course), 403);
        abort_unless($this->access->unlockAt($lesson, $this->access->startedAt($request->user(), $lesson->course)) === null, 403, __('Bu ders henüz açılmadı.'));

        return $lesson;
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
