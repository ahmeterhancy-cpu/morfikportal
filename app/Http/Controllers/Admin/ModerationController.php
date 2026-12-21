<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Yorum ve soru moderasyonu: yönetici ve asistan hepsini, eğitmen yalnız kendi kurslarını görür. */
class ModerationController extends Controller
{
    public function reviews(Request $request)
    {
        $status = $request->query('durum', 'pending');
        $reviews = Review::with(['user', 'course'])->tap(fn ($q) => $this->scope($q, $request))->where('status', $status)->latest()->paginate(25)->withQueryString();

        return view('admin.moderation.reviews', ['reviews' => $reviews, 'durum' => $status]);
    }

    public function updateReview(Request $request, Review $review)
    {
        $this->owns($request, $review->course->instructor_id);
        $review->update(['status' => $request->validate(['status' => ['required', Rule::enum(ReviewStatus::class)]])['status']]);

        return back()->with('status', __('Kaydedildi.'));
    }

    public function questions(Request $request)
    {
        $status = $request->query('durum', 'pending');
        $questions = Question::with(['user', 'course', 'answers.user'])->tap(fn ($q) => $this->scope($q, $request))->where('status', $status)->latest()->paginate(25)->withQueryString();

        return view('admin.moderation.questions', ['questions' => $questions, 'durum' => $status]);
    }

    public function updateQuestion(Request $request, Question $question)
    {
        $this->owns($request, $question->course->instructor_id);
        $question->update(['status' => $request->validate(['status' => ['required', Rule::enum(ReviewStatus::class)]])['status']]);

        return back()->with('status', __('Kaydedildi.'));
    }

    /** Yanıt yazınca soru da otomatik yayınlanır. */
    public function answer(Request $request, Question $question)
    {
        $this->owns($request, $question->course->instructor_id);
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']], [], ['body' => 'yanıt']);

        $question->answers()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        $question->update(['status' => ReviewStatus::Approved]);

        return back()->with('status', __('Yanıt yayınlandı.'));
    }

    private function scope($query, Request $request): void
    {
        $user = $request->user();
        if (! $user->hasAnyRole(['yonetici', 'asistan'])) {
            $query->whereHas('course', fn ($c) => $c->where('instructor_id', $user->id));
        }
    }

    private function owns(Request $request, ?int $instructorId): void
    {
        $user = $request->user();
        abort_unless($user->hasAnyRole(['yonetici', 'asistan']) || ($user->hasRole('egitmen') && $instructorId === $user->id), 403);
    }
}
