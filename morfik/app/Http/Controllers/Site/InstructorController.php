<?php

namespace App\Http\Controllers\Site;

use App\Enums\CourseType;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\InstructorProfile;
use App\Models\Review;

class InstructorController extends Controller
{
    public function index()
    {
        $profiles = InstructorProfile::public()->with('user')->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id')->get();
        $counts = Course::published()->whereIn('instructor_id', $profiles->pluck('user_id'))->selectRaw('instructor_id, count(*) as n')->groupBy('instructor_id')->pluck('n', 'instructor_id');
        $profiles->each(fn ($p) => $p->courses_count = (int) ($counts[$p->user_id] ?? 0));

        return view('site.instructors.index', ['profiles' => $profiles]);
    }

    public function show(string $slug)
    {
        $profile = InstructorProfile::public()->with('user')->where('slug', $slug)->firstOrFail();
        $base = Course::published()->with('category')->where('instructor_id', $profile->user_id);

        $courses = (clone $base)->whereIn('type', \App\Enums\CourseType::curriculumValues())->orderByDesc('is_featured')->orderByDesc('published_at')->get();
        $events = (clone $base)->where('type', CourseType::InPerson->value)->orderByDesc('published_at')->get();
        [$live, $events] = $events->partition(fn ($c) => (bool) $c->is_live_online); // canlı online eğitimler ayrı başlıkta
        $rating = Review::where('status', 'approved')->whereIn('course_id', $courses->pluck('id')->merge($events->pluck('id'))->merge($live->pluck('id')))->avg('rating');

        return view('site.instructors.show', ['profile' => $profile, 'courses' => $courses, 'live' => $live->values(), 'events' => $events->values(), 'rating' => $rating]);
    }
}
