<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Courses\PublishCourse;
use App\Actions\Courses\SaveCourseStep;
use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CourseStepRequest;
use App\Models\Category;
use App\Models\CertificateTemplate;
use App\Models\Course;
use App\Models\User;
use App\Services\Courses\CourseChecklist;
use App\Services\Courses\CourseSteps;
use App\Support\InstructorSplit;
use App\Support\Shares;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Yönetim › Kurs Oluşturucu: kurs ve etkinlikleri adım adım oluşturur/düzenler.
 * Her adım ayrı kaydedilir ve ayrı doğrulanır; "Yayınla" tüm adımları kayıtlı veriden yeniden denetler.
 */
class CourseBuilderController extends Controller
{
    public function create(Request $request)
    {
        $this->authorize('create', Course::class);
        $group = (string) $request->route('type');
        $kind = in_array($request->query('tur'), CourseSteps::KINDS, true)
            ? $request->query('tur')
            : ($group === 'in_person' ? 'in_person' : 'online');

        $course = new Course([
            'type' => CourseSteps::typeFor($kind), 'format' => \App\Enums\CourseFormat::tryFrom($kind), 'status' => CourseStatus::Draft,
            'certificate_enabled' => true,
        ]);

        return view('admin.courses.builder', $this->data($course, 'temel', $request->user()));
    }

    public function edit(Request $request, Course $course)
    {
        $this->authorize('update', $course);
        // Tür değiştiyse (ör. hibrit) doğru listenin adresine
        if ($course->type->group() !== (string) $request->route('type')) {
            return redirect($course->builderUrl($request->query('adim')));
        }

        $step = CourseSteps::normalize($request->query('adim'), $course);

        return view('admin.courses.builder', $this->data($course, $step, $request->user()));
    }

    /** İlk kayıt (1. adım): kurs taslak olarak oluşur. Danışmanlık kartı paket sayfasına yönlendirir. */
    public function store(Request $request, SaveCourseStep $save, PublishCourse $publish)
    {
        $this->authorize('create', Course::class);
        if ($request->input('kind') === 'consulting') {
            abort_unless(feature('appointments') && $request->user()->hasRole('yonetici'), 403);

            return redirect(route('admin.consulting.packages').'#yeni-paket');
        }

        /** @var CourseStepRequest $form */
        $form = app(CourseStepRequest::class);
        $course = $save->handle(new Course, 'temel', $form->validated(), $request->user(), ['cover' => $request->file('cover')]);

        return $this->respond($form, $course, 'temel', $publish, __('Taslak olarak kaydedildi.'));
    }

    public function update(CourseStepRequest $request, Course $course, string $step, SaveCourseStep $save, PublishCourse $publish)
    {
        $this->authorize('update', $course);
        abort_unless(array_key_exists($step, CourseSteps::all($course)), 404);

        $extra = ['cover' => $request->file('cover')];
        if ($step === 'fiyat' && $request->user()->hasRole('yonetici')) {
            $extra['shares'] = Shares::fromRequest($request);
            if ($request->filled('instructor_shares_present')) {
                $extra['instructor_shares'] = InstructorSplit::fromRequest($request, $course->instructors()->pluck('users.id')->map(fn ($id) => (int) $id)->all());
            }
        }
        if ($step !== 'mufredat') {
            $save->handle($course, $step, $request->validated(), $request->user(), $extra);
        }

        return $this->respond($request, $course->refresh(), $step, $publish, __('Kaydedildi.'));
    }

    /** Başlıktan benzersiz adres önerisi / elle girilen adresin uygunluğu (JSON). */
    public function slug(Request $request): JsonResponse
    {
        $this->authorize('create', Course::class);
        $ignore = $request->integer('kurs') ?: null;
        $slug = trim((string) $request->query('adres', ''));

        if ($slug !== '') {
            $normal = \Illuminate\Support\Str::slug($slug, '-', 'tr');
            $taken = Course::withTrashed()->where('slug', $normal)->when($ignore, fn ($q) => $q->whereKeyNot($ignore))->exists();

            return response()->json(['slug' => $normal, 'taken' => $taken, 'suggestion' => $taken ? Course::uniqueSlug($normal, $ignore) : $normal]);
        }

        $title = trim((string) $request->query('baslik', ''));

        return response()->json(['slug' => $title === '' ? '' : Course::uniqueSlug($title, $ignore), 'taken' => false]);
    }

    private function respond(CourseStepRequest $request, Course $course, string $step, PublishCourse $publish, string $message): JsonResponse|RedirectResponse
    {
        $intent = $request->intent();

        if ($request->publishing()) {
            $result = $publish->handle($course, $request->user());
            if ($result['step'] !== null) {
                if ($request->wantsJson()) {
                    return response()->json(['message' => __('Yayınlamak için eksikler var.'), 'errors' => $result['errors'], 'step' => $result['step']], 422);
                }

                return redirect($course->builderUrl($result['step']))
                    ->withErrors($result['errors'])
                    ->with('publish_error', __('Yayınlamak için eksikler var. İşaretli alanları tamamlayın.'));
            }
            $message = $course->isScheduled()
                ? __('Yayın planlandı: :d', ['d' => $course->published_at->format('d.m.Y H:i')])
                : __('Yayınlandı.');
        } elseif ($intent === 'unpublish') {
            $publish->unpublish($course);
            $message = __('Taslağa alındı; sitede görünmüyor.');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true, 'saved_at' => now()->format('H:i'), 'slug' => $course->slug, 'status' => $course->status->value,
                'checklist' => CourseChecklist::for($course),
            ]);
        }

        $target = match ($intent) {
            'next' => CourseSteps::neighbour($step, 1, $course),
            'prev' => CourseSteps::neighbour($step, -1, $course),
            'goto' => CourseSteps::normalize($request->input('goto'), $course),
            default => $step,
        };

        return redirect($course->builderUrl($target))->with('status', $message)->with('saved_at', now()->format('H:i'));
    }

    /** Görünüm verisi: seçenekler, özet, adım içeriği (müfredat/oturumlar). */
    private function data(Course $course, string $step, User $user): array
    {
        $data = [
            'course' => $course, 'step' => $step, 'steps' => CourseSteps::all($course),
            'isAdmin' => $user->hasRole('yonetici'),
            'categories' => Category::orderBy('sort_order')->pluck('name', 'id')->all(),
            'instructors' => User::role(['egitmen', 'yonetici'])->orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])->all(),
            'courseInstructors' => $course->exists ? $course->instructors()->get(['users.id', 'users.name']) : collect(),
            'prerequisites' => Course::whereIn('type', CourseType::curriculumValues())->when($course->exists, fn ($q) => $q->whereKeyNot($course->id))->orderBy('title')->pluck('title', 'id')->all(),
            'templates' => feature('certificates') ? CertificateTemplate::options() : [],
            'defaultTemplateId' => feature('certificates') ? CertificateTemplate::resolveDefault()->id : null,
            'checklist' => CourseChecklist::for($course),
            'lessonCount' => $course->exists ? $course->lessons()->count() : 0,
            'sessionCount' => $course->exists ? $course->sessions()->count() : 0,
            'consulting' => feature('appointments') && $user->hasRole('yonetici'),
        ];

        if ($step === 'mufredat' && $course->exists) {
            if ($course->hasCurriculum()) {
                $course->load(['sections' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'), 'sections.lessons.attachments', 'quizzes']);
                $data['orphans'] = $course->lessons()->with('attachments')->where(fn ($q) => $q->whereNull('section_id')->orWhereNotIn('section_id', $course->sections->pluck('id')))->orderBy('sort_order')->get();
            }
            if ($course->hasSessions()) {
                $data['sessions'] = $course->sessions()->with(['days' => fn ($q) => $q->withCount('attendances')])
                    ->withCount(['tickets as sold_count' => fn ($q) => $q->where('status', '!=', 'cancelled'), 'waitlists as waiting_count' => fn ($q) => $q->where('status', 'waiting')])
                    ->orderBy('starts_at')->get();
            }
        }

        return $data;
    }
}
