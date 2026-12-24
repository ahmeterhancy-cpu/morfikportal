<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Community\AnswerQuestion;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModerationBulkRequest;
use App\Models\Answer;
use App\Models\Course;
use App\Models\Question;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Yorumlar & Soru-Cevap: yönetici ve asistan hepsini, eğitmen yalnız kendi kurslarını görür ve yönetir.
 * Silme yalnız yönetici. Yanıt yazılınca soru yayına girer ve öğrenciye bildirim gider.
 */
class ModerationController extends Controller
{
    public function reviews(Request $request)
    {
        $status = $this->status($request);
        $rating = $request->integer('puan') ?: null;
        $reviews = $this->filtered(Review::query(), $request)
            ->with(['user', 'course'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($rating, fn ($q) => $q->where('rating', $rating))
            ->when($this->term($request), fn ($q, $t) => $q->where(fn ($w) => $w->where('body', 'like', "%{$t}%")->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$t}%"))))
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")->latest()
            ->paginate(20)->withQueryString();

        return view('admin.moderation.reviews', $this->shared($request, Review::query()) + [
            'reviews' => $reviews, 'durum' => $status, 'puan' => $rating,
        ]);
    }

    public function updateReview(Request $request, Review $review)
    {
        $this->owns($request, $review->course->instructor_id);
        $review->update(['status' => $request->validate(['status' => ['required', Rule::enum(ReviewStatus::class)]])['status']]);

        return back()->with('status', __('Kaydedildi.'));
    }

    public function destroyReview(Request $request, Review $review)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
        $review->delete();

        return back()->with('status', __('Yorum silindi.'));
    }

    public function bulkReviews(ModerationBulkRequest $request)
    {
        $n = $this->bulk($request, Review::query());

        return back()->with('status', __(':n yorum güncellendi.', ['n' => $n]));
    }

    public function questions(Request $request)
    {
        $status = $this->status($request);
        $questions = $this->filtered(Question::query(), $request)
            ->with(['user', 'course', 'lesson', 'answers.user'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($this->term($request), fn ($q, $t) => $q->where(fn ($w) => $w->where('body', 'like', "%{$t}%")->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$t}%"))))
            ->orderBy('created_at', $status === 'pending' ? 'asc' : 'desc')
            ->paginate(15)->withQueryString();

        return view('admin.moderation.questions', $this->shared($request, Question::query()) + [
            'questions' => $questions, 'durum' => $status,
        ]);
    }

    public function updateQuestion(Request $request, Question $question)
    {
        $this->owns($request, $question->course->instructor_id);
        $question->update(['status' => $request->validate(['status' => ['required', Rule::enum(ReviewStatus::class)]])['status']]);

        return back()->with('status', __('Kaydedildi.'));
    }

    public function answer(Request $request, Question $question, AnswerQuestion $answer)
    {
        $this->owns($request, $question->course->instructor_id);
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:3000']], [], ['body' => 'yanıt']);

        $answer->handle($question, $request->user(), $data['body']);

        return back()->with('status', __('Yanıt yayınlandı; öğrenciye bildirim gönderilecek.'));
    }

    public function destroyQuestion(Request $request, Question $question)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
        $question->delete();

        return back()->with('status', __('Soru silindi.'));
    }

    public function destroyAnswer(Request $request, Answer $answer)
    {
        $answer->loadMissing('question.course');
        $user = $request->user();
        abort_unless($user->hasRole('yonetici') || $answer->user_id === $user->id, 403);
        $answer->delete();

        return back()->with('status', __('Yanıt silindi.'));
    }

    public function bulkQuestions(ModerationBulkRequest $request)
    {
        $n = $this->bulk($request, Question::query());

        return back()->with('status', __(':n soru güncellendi.', ['n' => $n]));
    }

    private function bulk(ModerationBulkRequest $request, Builder $query): int
    {
        $data = $request->validated();
        $query = $this->filtered($query, $request)->whereKey($data['ids']);

        return match ($data['action']) {
            'approve' => $query->update(['status' => ReviewStatus::Approved->value]),
            'reject' => $query->update(['status' => ReviewStatus::Rejected->value]),
            'delete' => $query->get()->each->delete()->count(),
        };
    }

    /** Sekme sayıları ve kurs süzgeci listesi (eğitmen yalnız kendi kursları). */
    private function shared(Request $request, Builder $base): array
    {
        $counts = $this->filtered($base, $request)->toBase()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $courses = Course::query()->when(! $this->seesAll($request), fn ($q) => $q->where('instructor_id', $request->user()->id))->orderBy('title')->pluck('title', 'id')->all();

        return [
            'counts' => ['pending' => (int) ($counts['pending'] ?? 0), 'approved' => (int) ($counts['approved'] ?? 0), 'rejected' => (int) ($counts['rejected'] ?? 0), 'all' => (int) $counts->sum()],
            'pendingReviews' => $this->filtered(Review::query(), $request, false)->where('status', 'pending')->count(),
            'pendingQuestions' => $this->filtered(Question::query(), $request, false)->where('status', 'pending')->count(),
            'courses' => $courses, 'kurs' => $request->integer('kurs') ?: null, 'q' => $this->term($request),
            'canDelete' => $request->user()->hasRole('yonetici'),
        ];
    }

    /** Kapsam (eğitmen) + kurs süzgeci. */
    private function filtered(Builder $query, Request $request, bool $withCourseFilter = true): Builder
    {
        if (! $this->seesAll($request)) {
            $query->whereHas('course', fn ($c) => $c->where('instructor_id', $request->user()->id));
        }
        if ($withCourseFilter && ($course = $request->integer('kurs'))) {
            $query->where('course_id', $course);
        }

        return $query;
    }

    private function status(Request $request): string
    {
        $s = (string) $request->query('durum', 'pending');

        return in_array($s, ['pending', 'approved', 'rejected', 'all'], true) ? $s : 'pending';
    }

    private function term(Request $request): ?string
    {
        $t = trim((string) $request->query('q', ''));

        return $t === '' ? null : str_replace(['%', '_'], ['\%', '\_'], $t);
    }

    private function seesAll(Request $request): bool
    {
        return $request->user()->hasAnyRole(['yonetici', 'asistan']);
    }

    private function owns(Request $request, ?int $instructorId): void
    {
        $user = $request->user();
        abort_unless($this->seesAll($request) || ($user->hasRole('egitmen') && $instructorId === $user->id), 403);
    }
}
