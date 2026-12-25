<?php

namespace App\Services\Courses;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Models\Course;
use App\Models\User;
use App\Support\IntroVideo;
use App\Support\Shares;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Kurs Oluşturucu adımları: sıra, etiketler, adım bazında doğrulama kuralları ve
 * yayınlarken kayıtlı kursun tüm adımlarının yeniden doğrulanması (hata hangi adımdaysa oraya gidilir).
 */
final class CourseSteps
{
    /** Kart değerleri; consulting kurs oluşturmaz, danışmanlık paketine yönlendirir. */
    public const KINDS = ['online', 'in_person', 'hybrid', 'workshop', 'camp'];

    /** @return array<string, string> anahtar => etiket (sertifika modülü kapalıysa Sertifika adımı yok) */
    public static function all(?Course $course = null): array
    {
        $sessionsOnly = $course && $course->exists && ! $course->hasCurriculum();
        $curriculumOnly = ! $course || ! $course->exists || ! $course->hasSessions();

        return array_filter([
            'temel' => __('Temel Bilgiler'),
            'mufredat' => $sessionsOnly ? __('Oturumlar') : ($curriculumOnly ? __('Müfredat') : __('Müfredat / Oturumlar')),
            'fiyat' => __('Fiyat & Erişim'),
            'sertifika' => feature('certificates') ? __('Sertifika') : null,
            'yayin' => __('SEO & Yayın'),
        ]);
    }

    /** Dar ekranda sekme etiketi. */
    public static function short(string $step): string
    {
        return match ($step) {
            'temel' => __('Temel'),
            'mufredat' => __('İçerik'),
            'fiyat' => __('Fiyat'),
            'sertifika' => __('Sertifika'),
            default => __('Yayın'),
        };
    }

    /** @return list<string> tüm adım anahtarları (rota kısıtı için; modülden bağımsız) */
    public static function keys(): array
    {
        return ['temel', 'mufredat', 'fiyat', 'sertifika', 'yayin'];
    }

    public static function normalize(?string $step, ?Course $course = null): string
    {
        $visible = array_keys(self::all($course));

        return in_array($step, $visible, true) ? $step : 'temel';
    }

    /** Görünür adımlarda komşu adım; $dir: 1 sonraki, -1 önceki. */
    public static function neighbour(string $step, int $dir, ?Course $course = null): string
    {
        $visible = array_keys(self::all($course));
        $i = array_search($step, $visible, true);
        $i = $i === false ? 0 : max(0, min(count($visible) - 1, $i + $dir));

        return $visible[$i];
    }

    /**
     * Adımın doğrulama kuralları. Girdi önceden normalize edilir (TL → kuruş, boş satırlar atılır).
     *
     * @param  bool  $publishing  yayınlarken zorunlu olanlar (ör. ücretli kursta fiyat)
     */
    public static function rules(string $step, ?Course $course, User $user, bool $publishing = false, array $input = []): array
    {
        $courseId = $course?->exists ? $course->id : null;
        $kind = (string) ($input['kind'] ?? $course?->kind() ?? 'online');
        $type = self::typeFor($kind) ?? $course?->type ?? CourseType::Online;

        return match ($step) {
            'temel' => [
                'kind' => ['required', Rule::in(self::KINDS), function ($attribute, $value, $fail) use ($course) {
                    if ($course?->exists && ($new = self::typeFor((string) $value)) && $new !== $course->type && self::hasSales($course)) {
                        $fail(__('Satışı veya kaydı olan eğitimin türü değiştirilemez.'));
                    }
                }],
                'title' => ['required', 'string', 'min:3', 'max:200'],
                'slug' => ['nullable', 'string', 'max:200', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('courses', 'slug')->ignore($courseId)],
                'summary' => ['nullable', 'string', 'max:500'],
                'description' => ['nullable', 'string', 'max:100000'],
                'category_id' => ['nullable', 'integer', 'exists:categories,id'],
                // Eğitmenler sıralı (ilk = sorumlu). Formdan gelmezse (eski istemci) liste değişmez.
                'instructor_ids' => ['required_with:instructors_present', 'array', 'max:'.Course::MAX_INSTRUCTORS, function ($attribute, $value, $fail) use ($user) {
                    if (! $user->hasRole('yonetici') && ! in_array($user->id, array_map('intval', (array) $value), true)) {
                        $fail(__('Kendinizi eğitmen listesinden çıkaramazsınız.'));
                    }
                }],
                'instructor_ids.*' => ['integer', 'distinct', Rule::in(User::role(['egitmen', 'yonetici'])->pluck('id')->all())],
                'level' => ['nullable', Rule::in(['baslangic', 'orta', 'ileri'])],
                'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:100000'],
                'prerequisite_course_id' => ['nullable', 'integer', Rule::exists('courses', 'id')->whereIn('type', CourseType::curriculumValues())->whereNull('deleted_at'), Rule::notIn(array_filter([$courseId]))],
                'location' => ['nullable', 'string', 'max:200'],
                'is_live_online' => ['nullable', 'boolean'],
                'accommodation' => ['nullable', 'string', 'max:3000'],
                'intro_video_url' => ['nullable', 'url:http,https', 'max:500', function ($attribute, $value, $fail) {
                    if (! IntroVideo::embedUrl($value)) {
                        $fail(__('Yalnız YouTube, Vimeo veya Bunny video bağlantısı girilebilir.'));
                    }
                }],
                'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                'remove_cover' => ['nullable', 'boolean'],
                'outcomes' => ['array', 'max:20'],
                'outcomes.*' => ['string', 'max:300'],
                'requirements' => ['array', 'max:20'],
                'requirements.*' => ['string', 'max:300'],
                'faq' => ['array', 'max:30'],
                'faq.*.q' => ['required', 'string', 'max:300'],
                'faq.*.a' => ['required', 'string', 'max:3000'],
            ],
            'mufredat' => [
                // Yayınlarken: müfredatlı türde en az bir ders
                'curriculum' => $publishing && $type->hasCurriculum() ? [function ($attribute, $value, $fail) {
                    if ((int) $value < 1) {
                        $fail(__('Yayınlamak için en az bir ders ekleyin.'));
                    }
                }] : [],
            ],
            'fiyat' => [
                'pricing' => ['required', Rule::in(['paid', 'free'])],
                'price' => ['exclude_if:pricing,free', $publishing ? 'required' : 'nullable', 'integer', $publishing ? 'min:1' : 'min:0', 'max:100000000'],
                'compare_price' => ['exclude_if:pricing,free', 'nullable', 'integer', 'min:0', 'max:100000000', function ($attribute, $value, $fail) use ($input) {
                    if ($value !== null && (int) ($input['price'] ?? 0) > 0 && (int) $value <= (int) $input['price']) {
                        $fail(__('Eski fiyat, satış fiyatından yüksek olmalı.'));
                    }
                }],
                'access_months' => ['nullable', 'integer', Rule::in(Course::ACCESS_MONTHS)],
                'in_subscription' => ['nullable', 'boolean'],
                'default_capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
                // Birebir görüşme hakkı (randevu modülü)
                'meeting_credits' => ['nullable', 'integer', 'min:0', 'max:10'],
                'meeting_minutes' => ['nullable', 'integer', 'min:15', 'max:240'],
                'meeting_instructors' => ['nullable', Rule::enum(\App\Enums\MeetingInstructorScope::class)],
                'meeting_validity_days' => ['nullable', 'integer', 'min:1', 'max:1000'],
            ] + ($user->hasRole('yonetici') ? Shares::RULES : []),
            'sertifika' => [
                'certificate_enabled' => ['nullable', 'boolean'],
                'certificate_template_id' => ['nullable', 'integer', 'exists:certificate_templates,id'],
            ],
            'yayin' => [
                'seo_title' => ['nullable', 'string', 'max:200'],
                'seo_description' => ['nullable', 'string', 'max:300'],
                'status' => ['nullable', Rule::enum(CourseStatus::class)],
                'published_at' => ['nullable', 'date'],
                'is_featured' => ['nullable', 'boolean'],
                'sort_order' => ['nullable', 'integer', 'min:0', 'max:65000'],
            ],
            default => [],
        };
    }

    public static function attributes(): array
    {
        return [
            'kind' => 'kurs tipi', 'title' => 'kurs başlığı', 'slug' => 'kalıcı bağlantı', 'summary' => 'kısa açıklama', 'description' => 'açıklama',
            'category_id' => 'kategori', 'instructor_ids' => 'eğitmenler', 'instructor_ids.*' => 'eğitmen', 'level' => 'zorluk', 'duration_minutes' => 'toplam süre',
            'prerequisite_course_id' => 'ön koşul kurs', 'location' => 'mekân', 'accommodation' => 'konaklama', 'intro_video_url' => 'tanıtım videosu',
            'cover' => 'kapak görseli', 'outcomes' => 'kazanımlar', 'outcomes.*' => 'kazanım', 'requirements' => 'gereksinimler', 'requirements.*' => 'gereksinim',
            'faq' => 'SSS', 'faq.*.q' => 'soru', 'faq.*.a' => 'cevap', 'pricing' => 'fiyatlama', 'price' => 'fiyat', 'compare_price' => 'eski fiyat',
            'access_months' => 'erişim süresi', 'default_capacity' => 'varsayılan kontenjan',
            'meeting_credits' => 'görüşme sayısı', 'meeting_minutes' => 'görüşme süresi', 'meeting_instructors' => 'görüşme eğitmeni', 'meeting_validity_days' => 'geçerlilik süresi', 'certificate_template_id' => 'sertifika şablonu',
            'seo_title' => 'SEO başlığı', 'seo_description' => 'SEO açıklaması', 'status' => 'durum', 'published_at' => 'yayın tarihi', 'sort_order' => 'sıra',
        ];
    }

    public static function typeFor(string $kind): ?CourseType
    {
        return match ($kind) {
            'online' => CourseType::Online,
            'hybrid' => CourseType::Hybrid,
            'in_person', 'workshop', 'camp' => CourseType::InPerson,
            default => null,
        };
    }

    public static function hasSales(Course $course): bool
    {
        return $course->enrollments()->exists()
            || \App\Models\Ticket::whereIn('course_session_id', $course->sessions()->select('id'))->exists();
    }

    /** Kayıtlı kursun adım girdisi (yayın denetimi için modelden). */
    public static function inputFromModel(string $step, Course $course): array
    {
        return match ($step) {
            'temel' => [
                'kind' => $course->kind(), 'title' => $course->title, 'slug' => $course->slug, 'summary' => $course->summary,
                'category_id' => $course->category_id, 'intro_video_url' => $course->intro_video_url,
                'outcomes' => $course->outcomes ?? [], 'requirements' => $course->requirements ?? [], 'faq' => $course->faq ?? [],
            ],
            'mufredat' => ['curriculum' => $course->lessons()->count()],
            'fiyat' => [
                'pricing' => $course->is_free ? 'free' : 'paid', 'price' => (int) $course->price, 'compare_price' => $course->compare_price,
                'access_months' => $course->access_months, 'default_capacity' => $course->default_capacity,
            ],
            'sertifika' => ['certificate_template_id' => $course->certificate_template_id],
            'yayin' => ['seo_title' => $course->seo_title, 'seo_description' => $course->seo_description],
            default => [],
        };
    }

    /**
     * Yayın öncesi tüm adımlar. @return array{step: ?string, errors: array<string, list<string>>} ilk hatalı adım ve hatalar
     */
    public static function validateForPublish(Course $course, User $user): array
    {
        $all = [];
        $first = null;
        foreach (array_keys(self::all($course)) as $step) {
            $input = self::inputFromModel($step, $course);
            // Yalnız modelden gelen alanlar denetlenir (dosya, eğitmen gibi formda kalanlar hariç)
            $rules = array_filter(self::rules($step, $course, $user, true, $input), fn ($r, $key) => array_key_exists(Str::before($key, '.'), $input), ARRAY_FILTER_USE_BOTH);
            $validator = Validator::make($input, $rules, [], self::attributes());
            if ($validator->fails()) {
                $first ??= $step;
                $all += $validator->errors()->toArray();
            }
        }

        return ['step' => $first, 'errors' => $all];
    }

    /** Hata anahtarından adım (ör. faq.0.a → temel). */
    public static function stepForField(string $key): string
    {
        $field = Str::before($key, '.');

        return match (true) {
            in_array($field, ['curriculum'], true) => 'mufredat',
            in_array($field, ['pricing', 'price', 'compare_price', 'access_months', 'in_subscription', 'default_capacity', 'meeting_credits', 'meeting_minutes', 'meeting_instructors', 'meeting_validity_days', 'share_system_pct', 'share_manager_pct', 'share_instructor_pct', 'instructor_shares'], true) => 'fiyat',
            in_array($field, ['certificate_enabled', 'certificate_template_id'], true) => 'sertifika',
            in_array($field, ['seo_title', 'seo_description', 'status', 'published_at', 'is_featured', 'sort_order'], true) => 'yayin',
            default => 'temel',
        };
    }
}
