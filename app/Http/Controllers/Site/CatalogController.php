<?php

namespace App\Http\Controllers\Site;

use App\Enums\CourseType;
use App\Enums\EventSessionStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\ConsultingPackage;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function courses(Request $request)
    {
        $sort = $request->query('sirala', 'yeni');
        $category = $request->query('kategori');
        $q = trim((string) $request->query('q', ''));

        $courses = Course::published()
            ->where('type', CourseType::Online->value)
            ->with('category')
            ->withAvg(['reviews as rating' => fn ($r) => $r->where('status', ReviewStatus::Approved->value)], 'rating')
            ->when($category, fn ($query) => $query->whereHas('category', fn ($c) => $c->where('slug', $category)))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('title', 'like', "%{$q}%")->orWhere('summary', 'like', "%{$q}%")))
            ->when($sort === 'fiyat-artan', fn ($query) => $query->orderBy('price'))
            ->when($sort === 'fiyat-azalan', fn ($query) => $query->orderByDesc('price'))
            ->when(! in_array($sort, ['fiyat-artan', 'fiyat-azalan'], true), fn ($query) => $query->orderByDesc('published_at'))
            ->paginate(12)
            ->withQueryString();

        return view('site.courses.index', [
            'courses' => $courses,
            'categories' => Category::orderBy('sort_order')->get(),
            'filters' => ['q' => $q, 'kategori' => $category, 'sirala' => $sort],
        ]);
    }

    public function course(string $slug)
    {
        $course = Course::published()->where('slug', $slug)->where('type', CourseType::Online->value)
            ->with(['category', 'instructor.instructorProfile', 'sections.lessons' => fn ($l) => $l->orderBy('sort_order')])
            ->firstOrFail();

        $reviews = $course->reviews()->with('user')->where('status', ReviewStatus::Approved->value)->latest()->limit(10)->get();

        return view('site.courses.show', [
            'course' => $course,
            'reviews' => $reviews,
            'rating' => $reviews->count() ? round($reviews->avg('rating'), 1) : null,
            'lessonCount' => $course->sections->sum(fn ($s) => $s->lessons->count()),
            'questions' => \App\Models\Question::with(['user', 'answers.user'])->where('course_id', $course->id)->where('status', ReviewStatus::Approved->value)->has('answers')->latest()->limit(10)->get(),
        ]);
    }

    public function events(Request $request)
    {
        $past = $request->boolean('gecmis');
        $format = in_array($request->query('bicim'), ['online', 'yuz-yuze'], true) ? $request->query('bicim') : null;

        $sessions = CourseSession::query()
            ->with(['course', 'days'])
            ->whereHas('course', fn ($c) => $c->published()->where('type', CourseType::InPerson->value)
                ->when($format, fn ($q) => $q->where('is_live_online', $format === 'online')))
            ->where('status', '!=', EventSessionStatus::Cancelled->value)
            ->when($past, fn ($q) => $q->where('starts_at', '<', now())->orderByDesc('starts_at'), fn ($q) => $q->where('starts_at', '>=', now())->orderBy('starts_at'))
            ->paginate(12)
            ->withQueryString();

        return view('site.events.index', ['sessions' => $sessions, 'past' => $past, 'format' => $format]);
    }

    public function event(string $slug)
    {
        $course = Course::published()->where('slug', $slug)->where('type', CourseType::InPerson->value)
            ->with(['category', 'instructor.instructorProfile'])->firstOrFail();

        $sessions = $course->sessions()->where('status', '!=', EventSessionStatus::Cancelled->value)
            ->where('starts_at', '>=', now())->with('days')->orderBy('starts_at')->get();
        $sessions->each->setRelation('course', $course); // N+1 önleme

        return view('site.events.show', ['course' => $course, 'sessions' => $sessions]);
    }

    public function consulting()
    {
        return $this->packages(\App\Enums\ConsultingCategory::Consulting);
    }

    public function healing()
    {
        return $this->packages(\App\Enums\ConsultingCategory::Healing);
    }

    private function packages(\App\Enums\ConsultingCategory $category)
    {
        return view('site.consulting', [
            'category' => $category,
            'packages' => ConsultingPackage::where('is_active', true)->where('category', $category->value)->orderByRaw('subgroup is not null')->orderBy('subgroup')->orderBy('sort_order')->orderBy('price')->get(),
        ]);
    }

    public function membership()
    {
        return view('site.membership', ['plans' => SubscriptionPlan::where('is_active', true)->with('courses')->orderBy('sort_order')->get()]);
    }

    /** Kitaplar mağazada e-kitap olarak satılır; mağaza kapalıysa yalnız tanıtım listesi. */
    public function books()
    {
        if (feature('shop')) {
            return redirect('/magaza?tur=kitap', 301);
        }

        return view('site.books', ['books' => \App\Models\Product::published()->where('is_book', true)->orderBy('sort_order')->get()]);
    }
}
