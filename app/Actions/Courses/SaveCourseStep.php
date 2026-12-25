<?php

namespace App\Actions\Courses;

use App\Enums\CourseFormat;
use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\User;
use App\Services\Courses\CourseSteps;
use App\Services\Courses\HtmlSanitizer;
use App\Support\ImageUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

/**
 * Kurs Oluşturucu: tek adımın doğrulanmış verisini kursa yazar. Yeni kurs ilk kayıtta taslak olarak oluşur.
 * Durum değişikliği (yayınla/taslağa al) burada değil, PublishCourse'ta.
 */
class SaveCourseStep
{
    /** @var list<int>|null kayıttan sonra yazılacak eğitmen listesi */
    private ?array $instructors = null;

    /**
     * @param  array<string, mixed>  $data  CourseStepRequest::validated()
     * @param  array{cover?: ?UploadedFile, shares?: array<string, ?int>, instructor_shares?: array<int, int>|null}  $extra  instructor_shares: anahtar varsa yazılır (null = eşit bölüşüm)
     */
    public function handle(Course $course, string $step, array $data, User $user, array $extra = []): Course
    {
        $this->instructors = null;
        match ($step) {
            'temel' => $this->basics($course, $data, $user, $extra['cover'] ?? null),
            'fiyat' => $this->pricing($course, $data, $user, $extra['shares'] ?? null),
            'sertifika' => $course->fill([
                'certificate_enabled' => (bool) ($data['certificate_enabled'] ?? false),
                'certificate_template_id' => $data['certificate_template_id'] ?? null,
            ]),
            'yayin' => $this->publishing($course, $data),
            default => null,
        };

        if (! $course->exists) {
            $course->status ??= CourseStatus::Draft;
            $course->price ??= 0;
            $course->certificate_enabled ??= true;
        }
        $course->save();

        if ($this->instructors !== null) {
            $course->syncInstructors($this->instructors);
        }
        if ($step === 'fiyat' && array_key_exists('instructor_shares', $extra) && $user->hasRole('yonetici')) {
            $course->setInstructorShares($extra['instructor_shares']);
        }

        return $course;
    }

    private function basics(Course $course, array $data, User $user, ?UploadedFile $cover): void
    {
        $kind = (string) $data['kind'];
        $type = CourseSteps::typeFor($kind);
        $format = CourseFormat::tryFrom($kind);
        $curriculum = $type->hasCurriculum();
        $inPerson = ! $curriculum;

        $slug = $data['slug'] ?? null;
        if (! $slug) {
            $slug = $course->slug ?: Course::uniqueSlug($data['title'], $course->id);
        }

        $course->fill([
            'type' => $type,
            'format' => $format,
            'title' => $data['title'],
            'slug' => $slug,
            'summary' => $data['summary'] ?? null,
            'description' => HtmlSanitizer::clean($data['description'] ?? null),
            'category_id' => $data['category_id'] ?? null,
            'level' => $curriculum ? ($data['level'] ?? null) : null,
            'duration_minutes' => $curriculum ? ($data['duration_minutes'] ?? null) : $course->duration_minutes,
            'prerequisite_course_id' => $curriculum ? ($data['prerequisite_course_id'] ?? null) : null,
            'location' => $type->hasSessions() ? ($data['location'] ?? null) : null,
            // Canlı online yalnız normal yüz yüze etkinlikte (atölye/kamp yerinde yapılır)
            'is_live_online' => $kind === 'in_person' && ! empty($data['is_live_online']),
            'accommodation' => $format ? ($data['accommodation'] ?? null) : null,
            'intro_video_url' => $data['intro_video_url'] ?? null,
            'outcomes' => ($data['outcomes'] ?? []) ?: null,
            'requirements' => ($data['requirements'] ?? []) ?: null,
            'faq' => ($data['faq'] ?? []) ?: null,
        ]);

        // Eğitmenler (ilk = sorumlu). Liste gelmezse değişmez; eğitmenin yeni kursunda kendisi atanır.
        $ids = isset($data['instructor_ids']) ? array_map('intval', $data['instructor_ids']) : null;
        if ($ids === null && ! $user->hasRole('yonetici') && (! $course->exists || ! $course->instructor_id)) {
            $ids = [$user->id];
        }
        if ($ids !== null) {
            $course->instructor_id = $ids[0] ?? null;
            $this->instructors = $ids;
        }

        if (! $curriculum) {
            $course->access_months = null;
            $course->in_subscription = false;
        }

        if ($cover) {
            ImageUpload::delete($course->cover_path);
            $course->cover_path = ImageUpload::store($cover, 'courses');
        } elseif (! empty($data['remove_cover']) && $course->cover_path) {
            ImageUpload::delete($course->cover_path);
            $course->cover_path = null;
        }
    }

    private function pricing(Course $course, array $data, User $user, ?array $shares): void
    {
        $free = ($data['pricing'] ?? 'paid') === 'free';

        $course->fill([
            'is_free' => $free,
            'price' => $free ? 0 : (int) ($data['price'] ?? 0),
            'compare_price' => $free ? null : ($data['compare_price'] ?? null),
            'access_months' => $course->hasCurriculum() ? ($data['access_months'] ?? null) : null,
            'in_subscription' => $course->hasCurriculum() && feature('membership_page') && ! empty($data['in_subscription']),
            'default_capacity' => $course->hasSessions() ? ($data['default_capacity'] ?? null) : null,
        ]);
        if ($shares !== null && $user->hasRole('yonetici')) {
            $course->fill($shares);
        }

        // Birebir görüşme hakkı: yalnız form alanı geldiyse (randevu modülü açıkken gösterilir)
        if (array_key_exists('meeting_credits', $data)) {
            $count = (int) ($data['meeting_credits'] ?? 0);
            $course->fill([
                'meeting_credits' => $count,
                'meeting_minutes' => $count ? (int) ($data['meeting_minutes'] ?? 60) : null,
                'meeting_instructors' => $data['meeting_instructors'] ?? 'all',
                'meeting_validity_days' => $count ? ($data['meeting_validity_days'] ?? null) : null,
            ]);
        }
    }

    private function publishing(Course $course, array $data): void
    {
        $course->fill([
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'is_featured' => ! empty($data['is_featured']),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        // İleri tarih: o ana kadar sitede görünmez (Course::scopePublished). Boş bırakılırsa yayınlanınca "şimdi" yazılır.
        $course->published_at = ! empty($data['published_at'])
            ? Carbon::parse($data['published_at'], config('app.timezone'))
            : ($course->status === CourseStatus::Published ? ($course->published_at ?? now()) : null);

        // Taslak/arşiv seçimi doğrudan uygulanır; "Yayında" PublishCourse ile (tüm adımlar denetlenir)
        $status = CourseStatus::tryFrom((string) ($data['status'] ?? ''));
        if ($status && $status !== CourseStatus::Published) {
            $course->status = $status;
        }
    }
}
