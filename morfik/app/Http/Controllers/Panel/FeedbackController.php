<?php

namespace App\Http\Controllers\Panel;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Question;
use App\Models\Review;
use App\Services\Learning\CourseAccess;
use Illuminate\Http\Request;

/** Yorum ve soru: yalnız kursa erişimi olan öğrenci yazar; yayından önce moderasyon. */
class FeedbackController extends Controller
{
    public function review(Request $request, Course $course, CourseAccess $access)
    {
        abort_unless($access->canAccess($request->user(), $course), 403);
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'body' => ['nullable', 'string', 'max:2000']], [], ['rating' => 'puan', 'body' => 'yorum']);

        Review::updateOrCreate(['user_id' => $request->user()->id, 'course_id' => $course->id], ['rating' => $data['rating'], 'body' => $data['body'] ?? null, 'status' => ReviewStatus::Pending]);

        return back()->with('status', __('Yorumunuz alındı, onaylandıktan sonra yayınlanacak.'));
    }

    public function question(Request $request, Course $course, CourseAccess $access)
    {
        abort_unless($access->canAccess($request->user(), $course), 403);
        $data = $request->validate(['body' => ['required', 'string', 'min:5', 'max:2000'], 'lesson_id' => ['nullable', 'integer']], [], ['body' => 'soru']);

        Question::create(['user_id' => $request->user()->id, 'course_id' => $course->id, 'lesson_id' => $course->lessons()->whereKey($data['lesson_id'] ?? 0)->value('id'), 'body' => $data['body'], 'status' => ReviewStatus::Pending]);

        return back()->with('status', __('Sorunuz alındı. Yanıtlanınca kurs sayfasında görünecek.'));
    }
}
