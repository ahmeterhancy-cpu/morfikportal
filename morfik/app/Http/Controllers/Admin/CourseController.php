<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Courses\ApplyCourseBulkAction;
use App\Actions\Courses\DuplicateCourse;
use App\Actions\Courses\ForceDeleteCourse;
use App\Enums\CourseBulkAction;
use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CourseBulkRequest;
use App\Http\Requests\Admin\CourseRequest;
use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Html;
use App\Support\ImageUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $type = $this->type($request);
        $this->authorize('viewAny', Course::class);
        $user = $request->user();

        $tab = in_array($request->query('durum'), ['published', 'draft', 'archived', 'cop'], true) ? $request->query('durum') : '';
        $sort = array_key_exists((string) $request->query('sirala'), $this->sorts()) ? $request->query('sirala') : 'yeni';
        $term = trim((string) $request->query('q', ''));
        $kinds = $this->kindFilters($type);
        $kind = array_key_exists((string) $request->query('tur'), $kinds) ? (string) $request->query('tur') : '';

        $scoped = fn () => Course::query()->whereIn('type', CourseType::forGroup($type))
            ->when($user->hasRole('egitmen') && ! $user->hasRole('yonetici'), fn ($q) => $q->forInstructor($user->id))
            ->tap(fn ($q) => match ($kind) {
                'online' => $q->where('type', CourseType::Online->value),
                'hibrit' => $q->where('type', CourseType::Hybrid->value),
                'yuz-yuze' => $q->whereNull('format')->where('is_live_online', false),
                'canli' => $q->where('is_live_online', true),
                'atolye' => $q->where('format', 'workshop'),
                'kamp' => $q->where('format', 'camp'),
                default => $q,
            });

        $byStatus = $scoped()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $counts = [
            '' => (int) $byStatus->sum(),
            'published' => (int) ($byStatus[CourseStatus::Published->value] ?? 0),
            'draft' => (int) ($byStatus[CourseStatus::Draft->value] ?? 0),
            'archived' => (int) ($byStatus[CourseStatus::Archived->value] ?? 0),
            'cop' => $scoped()->onlyTrashed()->count(),
        ];

        $courses = $scoped()->select('courses.*')
            ->when($tab === 'cop', fn ($q) => $q->onlyTrashed())
            ->when($tab !== '' && $tab !== 'cop', fn ($q) => $q->where('status', $tab))
            ->when($term !== '', fn ($q) => $q->where('title', 'like', "%{$term}%"))
            ->with(['category', 'instructors'])->withCount(['lessons', 'sessions'])
            ->addSelect(['students_count' => $this->studentCount($type)])
            ->tap(fn ($q) => match ($sort) {
                'sira' => $q->orderBy('sort_order')->orderBy('id'),
                'guncel' => $q->orderByDesc('updated_at')->orderByDesc('id'),
                'ad' => $q->orderBy('title'),
                'fiyat-artan' => $q->orderBy('price')->orderBy('id'),
                'fiyat-azalan' => $q->orderByDesc('price')->orderByDesc('id'),
                'ogrenci' => $q->orderByDesc('students_count')->orderByDesc('id'),
                default => $q->orderByDesc('id'),
            })
            ->paginate(20)->withQueryString();

        return view('admin.courses.index', [
            'courses' => $courses, 'type' => $type, 'tab' => $tab, 'counts' => $counts,
            'sorts' => $this->sorts(), 'filters' => ['q' => $term, 'durum' => $tab, 'sirala' => $sort, 'tur' => $kind], 'kinds' => $kinds,
            'bulkOptions' => \App\Enums\CourseBulkAction::options($tab === 'cop'),
            'canBulk' => $user->hasAnyRole(['yonetici', 'egitmen']),
        ]);
    }

    public function bulk(CourseBulkRequest $request, ApplyCourseBulkAction $bulk)
    {
        $action = CourseBulkAction::from($request->validated('action'));
        $n = $bulk->handle($request->user(), $this->type($request), $action, array_map('intval', $request->validated('ids')));

        return back()->with('status', __(':n kayıt için işlem uygulandı: :action', ['n' => $n, 'action' => $action->label()]));
    }

    public function duplicate(Request $request, Course $course, DuplicateCourse $duplicate)
    {
        $type = $this->type($request);
        abort_unless($course->type->group() === $type, 404);
        $this->authorize('create', Course::class);
        $this->authorize('update', $course);

        $copy = $duplicate->handle($course);

        return redirect(route($this->routeName($type, 'edit'), $copy))->with('status', __('Kopya taslak olarak oluşturuldu.'));
    }

    public function restore(Request $request, int $id)
    {
        $course = $this->trashed($request, $id);
        $this->authorize('delete', $course);
        $course->restore();

        return back()->with('status', __('Geri yüklendi.'));
    }

    public function forceDestroy(Request $request, int $id, ForceDeleteCourse $action)
    {
        $course = $this->trashed($request, $id);
        $this->authorize('delete', $course);

        if (! $action->handle($course)) {
            return back()->with('error', __('Bu kayda bağlı sipariş, erişim veya bilet olduğu için kalıcı silinemez. Çöpte kalabilir.'));
        }

        return back()->with('status', __('Kalıcı olarak silindi.'));
    }

    /** Tek formla kayıt (uyumluluk; ekran Kurs Oluşturucu'dur). */
    public function store(CourseRequest $request)
    {
        $type = $this->type($request);
        $this->authorize('create', Course::class);

        $course = new Course(['type' => CourseType::from($type)]);
        $this->fill($course, $request);
        $course->save();

        return redirect(route($this->routeName($type, 'edit'), $course))->with('status', __('Kaydedildi.'));
    }

    public function update(CourseRequest $request, Course $course)
    {
        $type = $this->type($request);
        $this->authorize('update', $course);
        abort_unless($course->type->group() === $type, 404);

        $this->fill($course, $request);
        $course->save();

        return back()->with('status', __('Kaydedildi.'));
    }

    public function destroy(Request $request, Course $course)
    {
        $type = $this->type($request);
        $this->authorize('delete', $course);
        $course->delete(); // soft delete: satın alımlar ve erişimler korunur, Çöp sekmesinden geri yüklenir

        return redirect(route($this->routeName($type, 'index')))->with('status', __('Çöpe taşındı.'));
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
        $isOnline = $course->hasCurriculum();

        $course->fill([
            'title' => $data['title'],
            'slug' => $data['slug'] ?? $course->slug ?: $this->uniqueSlug($data['title']),
            'summary' => $data['summary'] ?? null,
            'description' => \App\Services\Courses\HtmlSanitizer::clean($data['description'] ?? null),
            'category_id' => $data['category_id'] ?? null,
            // Eğitmen yalnız kendisine atayabilir
            'instructor_id' => $user->hasRole('yonetici') ? ($data['instructor_id'] ?? null) : ($course->instructor_id ?: $user->id),
            'price' => $data['price'],
            'is_free' => (int) $data['price'] === 0,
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
            'intro_video_url' => $data['intro_video_url'] ?? null,
            'outcomes' => $data['outcomes'] ?: null,
            'requirements' => $data['requirements'] ?: null,
            'faq' => $data['faq'] ?: null,
            // Erişim süresi ve ön koşul yalnız online kursta anlamlı
            'access_months' => $isOnline ? ($data['access_months'] ?? null) : null,
            'prerequisite_course_id' => $isOnline ? ($data['prerequisite_course_id'] ?? null) : null,
        ]);
        if ($user->hasRole('yonetici')) {
            $course->fill(\App\Support\Shares::fromRequest($request));
        }
        // Sertifika şablonu (boş = varsayılan). Alan yalnız sertifika modülü açıkken formda; yoksa dokunulmaz.
        if ($request->has('certificate_template_id')) {
            $course->certificate_template_id = $data['certificate_template_id'] ?? null;
        }

        // İleri tarih verilirse kurs o ana kadar sitede görünmez (Course::scopePublished)
        if (! empty($data['published_at'])) {
            $course->published_at = Carbon::parse($data['published_at'], config('app.timezone'));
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
        return Course::uniqueSlug($title);
    }

    /** Öğrenci sayısı alt sorgusu: online = aktif erişim, etkinlik = tüm oturumlardaki geçerli/kullanılmış bilet. */
    private function studentCount(string $type)
    {
        if ($type === 'online') {
            return Enrollment::selectRaw('count(*)')->whereColumn('enrollments.course_id', 'courses.id')->where('enrollments.status', 'active');
        }

        return Ticket::selectRaw('count(*)')->join('course_sessions', 'course_sessions.id', '=', 'tickets.course_session_id')
            ->whereColumn('course_sessions.course_id', 'courses.id')->whereIn('tickets.status', ['valid', 'used']);
    }

    private function trashed(Request $request, int $id): Course
    {
        return Course::onlyTrashed()->whereIn('type', CourseType::forGroup($this->type($request)))->findOrFail($id);
    }

    /** @return array<string, string> */
    private function sorts(): array
    {
        return [
            'sira' => __('Sıra'), 'yeni' => __('En yeni'), 'guncel' => __('Son güncellenen'), 'ad' => __('Ada göre (A-Z)'),
            'fiyat-artan' => __('Fiyat (artan)'), 'fiyat-azalan' => __('Fiyat (azalan)'), 'ogrenci' => __('Öğrenci sayısı'),
        ];
    }

    /** @return array<string, string> liste türü süzgeci (?tur=) */
    private function kindFilters(string $group): array
    {
        return $group === 'in_person'
            ? ['' => __('Tümü'), 'yuz-yuze' => __('Yüz yüze'), 'canli' => __('Canlı online'), 'atolye' => __('Atölye'), 'kamp' => __('Kamp')]
            : ['' => __('Tümü'), 'online' => __('Online'), 'hibrit' => __('Hibrit')];
    }

    private function routeName(string $type, string $action): string
    {
        return 'admin.'.($type === 'online' ? 'courses' : 'events').'.'.$action;
    }
}
