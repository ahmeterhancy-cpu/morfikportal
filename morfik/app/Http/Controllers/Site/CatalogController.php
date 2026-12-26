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

        $kind = in_array($request->query('tur'), ['online', 'yuz-yuze', 'hibrit'], true) ? $request->query('tur') : null;

        // Online, hibrit ve yüz yüze eğitimlerin hepsi; yüz yüzeler kendi etkinlik sayfasına bağlanır.
        $courses = Course::published()
            ->when($kind === 'online', fn ($query) => $query->where('type', CourseType::Online->value))
            ->when($kind === 'yuz-yuze', fn ($query) => $query->where('type', CourseType::InPerson->value))
            ->when($kind === 'hibrit', fn ($query) => $query->where('type', CourseType::Hybrid->value))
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
            'filters' => ['q' => $q, 'kategori' => $category, 'sirala' => $sort, 'tur' => $kind],
        ]);
    }

    public function course(Request $request, string $slug)
    {
        [$course, $preview] = $this->findForView($request, $slug, CourseType::curriculumValues());
        $course->load(['category', 'instructor.instructorProfile', 'instructors.instructorProfile', 'sections' => fn ($s) => $s->orderBy('sort_order')->orderBy('id'), 'sections.lessons' => fn ($l) => $l->orderBy('sort_order')]);

        $reviews = $course->reviews()->with('user')->where('status', ReviewStatus::Approved->value)->latest()->limit(10)->get();

        return view('site.courses.show', [
            'course' => $course,
            'preview' => $preview,
            'reviews' => $reviews,
            'rating' => $reviews->count() ? round($reviews->avg('rating'), 1) : null,
            'lessonCount' => $course->sections->sum(fn ($s) => $s->lessons->count()),
            'questions' => \App\Models\Question::with(['user', 'answers.user'])->where('course_id', $course->id)->where('status', ReviewStatus::Approved->value)->has('answers')->latest()->limit(10)->get(),
            // Hibrit: tarih seçilerek alınır (bilet + online erişim)
            'sessions' => $course->hasSessions() ? $this->upcomingSessions($course) : collect(),
            'enrolled' => $request->user() && app(\App\Services\Learning\CourseAccess::class)->canAccess($request->user(), $course),
        ]);
    }

    /**
     * Yayındaki kurs; değilse (taslak, planlı, arşiv) yalnız yetkili personel "Taslak önizleme" ile görür, diğerlerine 404.
     *
     * @param  list<string>  $types
     * @return array{0: Course, 1: bool}
     */
    private function findForView(Request $request, string $slug, array $types): array
    {
        $course = Course::published()->where('slug', $slug)->whereIn('type', $types)->first();
        if ($course) {
            return [$course, false];
        }

        $draft = Course::where('slug', $slug)->whereIn('type', $types)->first();
        abort_unless($draft && $request->user()?->can('preview', $draft), 404);

        return [$draft, true];
    }

    private function upcomingSessions(Course $course)
    {
        $sessions = $course->sessions()->where('status', '!=', EventSessionStatus::Cancelled->value)
            ->where('starts_at', '>=', now())->with('days')->orderBy('starts_at')->get();
        $sessions->each->setRelation('course', $course); // N+1 önleme

        return $sessions;
    }

    public function events(Request $request)
    {
        $past = $request->boolean('gecmis');
        $format = in_array($request->query('bicim'), ['online', 'yuz-yuze'], true) ? $request->query('bicim') : null;

        $sessions = CourseSession::query()
            ->with(['course', 'days'])
            ->whereHas('course', fn ($c) => $c->published()->whereIn('type', \App\Enums\CourseType::sessionValues())
                ->when($format, fn ($q) => $q->where('is_live_online', $format === 'online')))
            ->where('status', '!=', EventSessionStatus::Cancelled->value)
            ->when($past, fn ($q) => $q->where('starts_at', '<', now())->orderByDesc('starts_at'), fn ($q) => $q->where('starts_at', '>=', now())->orderBy('starts_at'))
            ->paginate(12)
            ->withQueryString();

        // Yayında olup henüz yaklaşan tarihi olmayan etkinlikler: "Tarihi yakında" olarak listelenir
        $undated = $past ? collect() : Course::published()->whereIn('type', \App\Enums\CourseType::sessionValues())
            ->when($format, fn ($q) => $q->where('is_live_online', $format === 'online'))
            ->whereDoesntHave('sessions', fn ($s) => $s->where('status', '!=', EventSessionStatus::Cancelled->value)->where('starts_at', '>=', now()))
            ->with('category')->orderByDesc('published_at')->limit(12)->get();

        return view('site.events.index', ['sessions' => $sessions, 'past' => $past, 'format' => $format, 'undated' => $undated]);
    }

    public function event(Request $request, string $slug)
    {
        [$course, $preview] = $this->findForView($request, $slug, [CourseType::InPerson->value]);
        $course->load(['category', 'instructor.instructorProfile', 'instructors.instructorProfile']);

        return view('site.events.show', ['course' => $course, 'sessions' => $this->upcomingSessions($course), 'preview' => $preview]);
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
