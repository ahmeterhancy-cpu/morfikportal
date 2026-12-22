<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CourseRequest;
use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use App\Support\Html;
use App\Support\ImageUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $type = $this->type($request);
        $this->authorize('viewAny', Course::class);
        $user = $request->user();

        $courses = Course::query()->where('type', $type)->with(['category', 'instructor'])->withCount(['lessons', 'sessions'])
            ->when($user->hasRole('egitmen') && ! $user->hasRole('yonetici'), fn ($q) => $q->where('instructor_id', $user->id))
            ->when($request->query('q'), fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->when($request->query('durum'), fn ($q, $status) => $q->where('status', $status))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.courses.index', ['courses' => $courses, 'type' => $type, 'filters' => $request->only('q', 'durum')]);
    }

    public function create(Request $request)
    {
        $type = $this->type($request);
        $this->authorize('create', Course::class);

        return view('admin.courses.form', $this->formData(new Course(['type' => $type, 'status' => CourseStatus::Draft, 'certificate_enabled' => true, 'instructor_id' => $request->user()->hasRole('egitmen') ? $request->user()->id : null]), $type));
    }

    public function store(CourseRequest $request)
    {
        $type = $this->type($request);
        $this->authorize('create', Course::class);

        $course = new Course(['type' => CourseType::from($type)]);
        $this->fill($course, $request);
        $course->save();

        return redirect(route($this->routeName($type, 'edit'), $course))->with('status', __('Kaydedildi.'));
    }

    public function edit(Request $request, Course $course)
    {
        $type = $this->type($request);
        $this->authorize('update', $course);
        abort_unless($course->type->value === $type, 404);

        return view('admin.courses.form', $this->formData($course, $type));
    }

    public function update(CourseRequest $request, Course $course)
    {
        $type = $this->type($request);
        $this->authorize('update', $course);
        abort_unless($course->type->value === $type, 404);

        $this->fill($course, $request);
        $course->save();

        return back()->with('status', __('Kaydedildi.'));
    }

    public function destroy(Request $request, Course $course)
    {
        $type = $this->type($request);
        $this->authorize('delete', $course);
        $course->delete(); // soft delete: satın alımlar ve erişimler korunur

        return redirect(route($this->routeName($type, 'index')))->with('status', __('Silindi.'));
    }

    /** Rota varsayılanı: kurslar = online, etkinlikler = in_person. */
    private function type(Request $request): string
    {
        return (string) $request->route('type');
    }

    private function fill(Course $course, CourseRequest $request): void
    {
        $data = $request->validated();
        $user = $request->user();

        $course->fill([
            'title' => $data['title'],
            'slug' => $data['slug'] ?? $course->slug ?: $this->uniqueSlug($data['title']),
            'summary' => $data['summary'] ?? null,
            'description' => Html::clean($data['description'] ?? null),
            'category_id' => $data['category_id'] ?? null,
            // Eğitmen yalnız kendisine atayabilir
            'instructor_id' => $user->hasRole('yonetici') ? ($data['instructor_id'] ?? null) : $user->id,
            'price' => $data['price'],
            'compare_price' => $data['compare_price'] ?? null,
            'status' => $data['status'],
            'level' => $data['level'] ?? null,
            'duration_minutes' => $data['duration_minutes'] ?? null,
            'location' => $data['location'] ?? null,
            // Yalnız etkinliklerde: canlı online (Zoom) etkinlik
            'is_live_online' => $this->type($request) === 'in_person' && $request->boolean('is_live_online'),
            'is_featured' => $request->boolean('is_featured'),
            'certificate_enabled' => $request->boolean('certificate_enabled'),
            'in_subscription' => $request->boolean('in_subscription'),
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
        ]);
        if ($user->hasRole('yonetici')) {
            $course->fill(\App\Support\Shares::fromRequest($request));
        }

        if ($course->status === CourseStatus::Published && ! $course->published_at) {
            $course->published_at = now();
        }
        if ($request->hasFile('cover')) {
            ImageUpload::delete($course->cover_path);
            $course->cover_path = ImageUpload::store($request->file('cover'), 'courses');
        }
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title, '-', 'tr') ?: 'egitim';
        $slug = $base;
        for ($i = 2; Course::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    private function formData(Course $course, string $type): array
    {
        return [
            'course' => $course, 'type' => $type,
            'categories' => Category::orderBy('sort_order')->pluck('name', 'id')->all(),
            'instructors' => User::role(['egitmen', 'yonetici'])->orderBy('name')->pluck('name', 'id')->all(),
        ];
    }

    private function routeName(string $type, string $action): string
    {
        return 'admin.'.($type === 'online' ? 'courses' : 'events').'.'.$action;
    }
}
