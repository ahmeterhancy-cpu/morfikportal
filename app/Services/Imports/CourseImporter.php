<?php

namespace App\Services\Imports;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Enums\ImportRowStatus;
use App\Enums\LessonType;
use App\Enums\Role;
use App\Enums\VideoProviderType;
use App\Models\Category;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Lesson;
use App\Models\User;
use App\Support\Html;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Kurs + müfredat: her satır bir ders. Kurs adresi (yoksa başlıktan) ile eşleşen online kurs güncellenir,
 * yoksa taslak açılır. Boş kurs/bölüm hücresi önceki satırdan devralınır. Hiçbir şey silinmez;
 * bölüm ve dersler dosyadaki sıraya dizilir, dosyada olmayanlar sonda kalır.
 * Bir kursun herhangi bir satırı hatalıysa o kursun hiçbir satırı yazılmaz.
 */
class CourseImporter extends Importer
{
    private const MAX_PRICE = 100000000;

    public function columns(): array
    {
        return [
            'course_title' => ['label' => 'Kurs', 'aliases' => ['kurs adı', 'kurs başlığı', 'kurs başlık', 'eğitim', 'course', 'course title', 'course name']],
            'course_slug' => ['label' => 'Adres', 'aliases' => ['kurs adresi', 'slug', 'course slug', 'url']],
            'section' => ['label' => 'Bölüm', 'aliases' => ['bölüm adı', 'section', 'section title', 'module', 'modül']],
            'lesson' => ['label' => 'Ders', 'aliases' => ['ders adı', 'ders başlığı', 'lesson', 'lesson title']],
            'type' => ['label' => 'Tür', 'aliases' => ['ders türü', 'tip', 'type', 'lesson type']],
            'duration' => ['label' => 'Süre', 'aliases' => ['duration', 'ders süresi', 'length']],
            'video' => ['label' => 'Video', 'aliases' => ['video url', 'video bağlantısı', 'video adresi', 'video link']],
            'preview' => ['label' => 'Önizleme', 'aliases' => ['ücretsiz önizleme', 'preview', 'free preview', 'is preview']],
            'drip_days' => ['label' => 'Açılış günü', 'aliases' => ['açılış', 'gün', 'drip', 'drip days']],
            'content' => ['label' => 'İçerik', 'aliases' => ['metin', 'content', 'ders içeriği']],
            'price' => ['label' => 'Fiyat', 'aliases' => ['fiyat tl', 'price', 'satış fiyatı']],
            'compare_price' => ['label' => 'Eski fiyat', 'aliases' => ['indirimsiz fiyat', 'liste fiyatı', 'old price', 'compare price', 'compare at price']],
            'category' => ['label' => 'Kategori', 'aliases' => ['category']],
            'level' => ['label' => 'Seviye', 'aliases' => ['level']],
            'status' => ['label' => 'Durum', 'aliases' => ['status', 'kurs durumu']],
            'summary' => ['label' => 'Özet', 'aliases' => ['kısa açıklama', 'summary']],
            'instructor' => ['label' => 'Eğitmen', 'aliases' => ['eğitmen e-posta', 'eğitmen eposta', 'instructor', 'instructor email']],
        ];
    }

    public function requiredColumns(): array
    {
        return [['course_title', 'course_slug']];
    }

    public function previewColumns(): array
    {
        return ['course' => __('Kurs'), 'section' => __('Bölüm'), 'lesson' => __('Ders'), 'type' => __('Tür'), 'duration' => __('Süre')];
    }

    public function sample(): array
    {
        return [
            ['Kurs', 'Adres', 'Bölüm', 'Ders', 'Tür', 'Süre', 'Video', 'Önizleme', 'Açılış günü', 'Fiyat', 'Eski fiyat', 'Kategori', 'Seviye', 'Durum', 'Özet'],
            [
                ['Excel ile Veri Analizi', 'excel-ile-veri-analizi', 'Giriş', 'Kursa hoş geldiniz', 'video', '3:20', 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'evet', '', '1.499', '1.999', '', 'başlangıç', 'taslak', 'Excel ile temel veri analizi'],
                ['', '', '', 'Arayüz tanıtımı', 'video', '12:05', 'https://vimeo.com/76979871', 'hayır', '', '', '', '', '', '', ''],
                ['', '', 'Formüller', 'Temel formüller', 'metin', '8', '', 'hayır', '7', '', '', '', '', '', ''],
                ['', '', '', 'Alıştırma dosyası', 'pdf', '', '', 'hayır', '7', '', '', '', '', '', ''],
            ],
        ];
    }

    protected function analyze(array $rows, User $actor, array $context): void
    {
        $isAdmin = $actor->hasRole(Role::Admin->value);
        $this->resolveKeys($rows);

        $keys = collect($rows)->pluck('plan.slug')->filter()->unique()->values();
        $courses = Course::withTrashed()->whereIn('slug', $keys)
            ->with(['sections' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'), 'sections.lessons'])
            ->get()->keyBy('slug');
        $categories = Category::all();
        $instructors = $isAdmin ? User::with('roles')->whereIn('email', collect($rows)->flatMap(fn ($r) => self::emails($r->get('instructor')))->unique()->values())->get()
            ->keyBy(fn ($u) => mb_strtolower($u->email)) : collect();

        foreach (collect($rows)->filter(fn ($r) => isset($r->plan['slug']))->groupBy(fn ($r) => $r->plan['slug']) as $key => $group) {
            $this->analyzeCourse((string) $key, $group, $courses->get($key), $actor, $isAdmin, $categories, $instructors);
        }
    }

    /** Kurs adresi ve bölüm adını satır satır çözer; boş hücre önceki satırdan devralınır. */
    private function resolveKeys(array $rows): void
    {
        $byTitle = [];
        foreach ($rows as $row) {
            if ($row->filled('course_slug') && $row->filled('course_title')) {
                $byTitle[mb_strtolower($row->get('course_title'))] ??= Str::slug($row->get('course_slug'), '-', 'tr');
            }
        }

        $prev = null;
        $lastSection = [];
        foreach ($rows as $row) {
            if (! $row->filled('course_title') && ! $row->filled('course_slug')) {
                if ($prev === null) {
                    $row->fail(__('Kurs başlığı veya adresi boş.'));

                    continue;
                }
                $key = $prev;
            } else {
                $key = $row->filled('course_slug')
                    ? Str::slug($row->get('course_slug'), '-', 'tr')
                    : ($byTitle[mb_strtolower($row->get('course_title'))] ?? Str::slug($row->get('course_title'), '-', 'tr'));
            }
            if ($key === '') {
                $row->fail(__('Kurs adresi oluşturulamadı.'));

                continue;
            }
            $row->plan['slug'] = $prev = $key;

            if ($row->filled('section')) {
                $lastSection[$key] = $row->get('section');
            }
            $row->plan['section'] = $row->filled('section') ? $row->get('section') : ($row->filled('lesson') ? ($lastSection[$key] ?? '') : '');
        }
    }

    /** @param  Collection<int, ImportRow>  $group */
    private function analyzeCourse(string $key, Collection $group, ?Course $course, User $actor, bool $isAdmin, Collection $categories, Collection $instructors): void
    {
        $first = $group->first();
        if ($course?->trashed()) {
            $first->fail(__('Bu adres çöpteki bir kursa ait; önce geri yükleyin veya kalıcı silin.'));
        } elseif ($course && $course->type !== CourseType::Online) {
            $first->fail(__('Bu adres yüz yüze bir etkinliğe ait.'));
        } elseif ($course && ! $actor->can('update', $course)) {
            $first->fail(__('Bu kursu düzenleme yetkiniz yok.'));
        } elseif (! $course && ! $actor->can('create', Course::class)) {
            $first->fail(__('Kurs oluşturma yetkiniz yok.'));
        }

        $data = [];
        foreach ($group as $row) {
            $this->courseFields($row, $data, $isAdmin, $categories, $instructors);
        }
        if (! $course && empty($data['title'])) {
            $first->fail(__('Yeni kurs için kurs başlığı gerekli.'));
        }

        $sections = $course ? $course->sections->keyBy(fn ($s) => mb_strtolower($s->title)) : collect();
        $seen = [];
        foreach ($group as $row) {
            $this->lessonFields($row, $sections, $seen, (bool) $course);
            $row->cells = [
                'course' => $data['title'] ?? $course?->title ?? $key,
                'section' => $row->plan['section'] ?? '',
                'lesson' => $row->get('lesson'),
                'type' => isset($row->plan['lesson']['type']) ? $row->plan['lesson']['type']->label() : null,
                'duration' => ! empty($row->plan['lesson']['duration_seconds']) ? Lesson::formatDuration($row->plan['lesson']['duration_seconds']) : null,
            ];
        }

        if ($group->contains(fn ($r) => ! $r->ok())) {
            foreach ($group as $row) {
                if ($row->ok()) {
                    $row->fail(__('Aynı kursun başka bir satırında hata var; kurs aktarılmayacak.'));
                }
            }

            return;
        }

        $first->plan['course'] = $course;
        $first->plan['course_data'] = $data;
    }

    private function courseFields(ImportRow $row, array &$data, bool $isAdmin, Collection $categories, Collection $instructors): void
    {
        $set = function (string $field, mixed $value, ?string $error) use ($row, &$data) {
            if ($error !== null) {
                $row->fail($error);
            } else {
                $data[$field] ??= $value; // ilk dolu değer geçerli
            }
        };

        if ($row->filled('course_title')) {
            $set('title', $row->get('course_title'), mb_strlen($row->get('course_title')) > 200 ? __('Kurs başlığı en çok 200 karakter olabilir.') : null);
        }
        foreach (['price' => __('Fiyat'), 'compare_price' => __('Eski fiyat')] as $field => $label) {
            if ($row->filled($field)) {
                $kurus = ImportValue::money($row->get($field));
                $set($field, $kurus, $kurus === null || $kurus > self::MAX_PRICE ? __(':f geçersiz: :v', ['f' => $label, 'v' => $row->get($field)]) : null);
            }
        }
        if ($row->filled('category')) {
            $needle = mb_strtolower($row->get('category'));
            $category = $categories->first(fn ($c) => mb_strtolower($c->name) === $needle || $c->slug === Str::slug($needle, '-', 'tr'));
            $set('category_id', $category?->id, $category ? null : __('Kategori bulunamadı: :v', ['v' => $row->get('category')]));
        }
        if ($row->filled('level')) {
            $level = ImportValue::choice($row->get('level'), ['baslangic' => ['başlangıç', 'beginner', 'temel'], 'orta' => ['intermediate', 'orta seviye'], 'ileri' => ['advanced', 'ileri seviye']]);
            $set('level', $level, $level ? null : __('Seviye başlangıç, orta veya ileri olmalı.'));
        }
        if ($row->filled('status')) {
            $status = ImportValue::choice($row->get('status'), ['draft' => ['taslak'], 'published' => ['yayında', 'yayın', 'yayımda', 'yayinla'], 'archived' => ['arşiv', 'arşivde']]);
            $set('status', $status ? CourseStatus::from($status) : null, $status ? null : __('Durum taslak, yayında veya arşiv olmalı.'));
        }
        if ($row->filled('summary')) {
            $set('summary', $row->get('summary'), mb_strlen($row->get('summary')) > 500 ? __('Özet en çok 500 karakter olabilir.') : null);
        }
        if ($row->filled('instructor')) {
            if (! $isAdmin) {
                $row->warn(__('Eğitmen sütunu yalnız yönetici için geçerli; yok sayıldı.'));
            } else {
                // Birden çok e-posta "," veya ";" ile; ilk = sorumlu
                $ids = [];
                $missing = [];
                foreach (self::emails($row->get('instructor')) as $email) {
                    $user = $instructors->get($email);
                    if ($user && $user->hasAnyRole([Role::Instructor->value, Role::Admin->value])) {
                        $ids[] = $user->id;
                    } else {
                        $missing[] = $email;
                    }
                }
                if (count(array_unique($ids)) > Course::MAX_INSTRUCTORS) {
                    $missing = [];
                    $row->fail(__('En çok :max eğitmen girilebilir.', ['max' => Course::MAX_INSTRUCTORS]));
                } else {
                    $set('instructor_ids', array_values(array_unique($ids)), $missing ? __('Eğitmen bulunamadı: :v', ['v' => implode(', ', $missing)]) : null);
                }
            }
        }
    }

    /** @return list<string> "a@x.com, b@x.com; c@x.com" → küçük harfli e-postalar */
    private static function emails(?string $raw): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($v) => mb_strtolower(trim($v)), preg_split('/[,;]+/', (string) $raw)))));
    }

    private function lessonFields(ImportRow $row, Collection $sections, array &$seen, bool $courseExists): void
    {
        $sectionTitle = (string) ($row->plan['section'] ?? '');
        $section = $sectionTitle !== '' ? $sections->get(mb_strtolower($sectionTitle)) : null;
        if (mb_strlen($sectionTitle) > 200) {
            $row->fail(__('Bölüm adı en çok 200 karakter olabilir.'));
        }

        if (! $row->filled('lesson')) {
            foreach (['type', 'duration', 'video', 'drip_days', 'content'] as $field) {
                if ($row->filled($field)) {
                    $row->fail(__('Ders adı boş.'));
                }
            }
            $row->status = $courseExists && ($sectionTitle === '' || $section) ? ImportRowStatus::Update : ImportRowStatus::New;

            return;
        }

        $title = $row->get('lesson');
        if ($sectionTitle === '') {
            $row->fail(__('Bölüm boş.'));
        }
        if (mb_strlen($title) > 200) {
            $row->fail(__('Ders adı en çok 200 karakter olabilir.'));
        }

        $type = $row->filled('type') ? $this->lessonType($row->get('type')) : LessonType::Video;
        if (! $type) {
            $row->fail(__('Ders türü tanınmadı: :v (video, metin, pdf, canlı, ödev)', ['v' => $row->get('type')]));
        }
        $duration = Lesson::parseDuration($row->get('duration'));
        if ($duration === null) {
            $row->fail(__('Süreyi 12, 12:30 veya 1:02:30 biçiminde yazın.'));
        }
        $video = $row->filled('video') ? $this->video($row->get('video')) : null;
        if ($row->filled('video') && ! $video) {
            $row->fail(__('Video bağlantısı tanınmadı (YouTube, Vimeo veya Bunny).'));
        }
        $preview = ImportValue::bool($row->get('preview'));
        if ($preview === null) {
            $row->fail(__('Önizleme evet veya hayır olmalı.'));
        }
        $drip = $row->get('drip_days');
        if ($drip !== '' && (! ctype_digit($drip) || (int) $drip > 3650)) {
            $row->fail(__('Açılış günü 0–3650 arası bir sayı olmalı.'));
        }
        if (mb_strlen($row->get('content')) > 100000) {
            $row->fail(__('İçerik çok uzun.'));
        }

        $dup = mb_strtolower($sectionTitle).'|'.mb_strtolower($title);
        if (isset($seen[$dup])) {
            $row->fail(__('Bu ders dosyada iki kez geçiyor (satır :n).', ['n' => $seen[$dup]]));
        }
        $seen[$dup] = $row->line;

        $existing = $section?->lessons->first(fn ($l) => mb_strtolower($l->title) === mb_strtolower($title));
        $row->status = $existing ? ImportRowStatus::Update : ImportRowStatus::New;

        $attrs = ['title' => $title, 'type' => $type];
        if ($row->filled('duration') || ! $existing) {
            $attrs['duration_seconds'] = (int) $duration;
        }
        if ($video) {
            [$attrs['video_provider'], $attrs['video_ref']] = $video;
        }
        if ($row->filled('preview') || ! $existing) {
            $attrs['is_preview'] = (bool) $preview;
        }
        if ($drip !== '' || ! $existing) {
            $attrs['drip_days'] = (int) $drip ?: null;
        }
        if ($row->filled('content')) {
            $attrs['content'] = Html::clean($row->get('content'));
        }
        $row->plan['lesson'] = $attrs;
        $row->plan['lesson_id'] = $existing?->id;
    }

    private function lessonType(string $raw): ?LessonType
    {
        $value = ImportValue::choice($raw, [
            'video' => ['vidyo'], 'text' => ['metin', 'yazı', 'okuma', 'makale'], 'pdf' => ['doküman', 'dosya'],
            'live' => ['canlı', 'canli ders', 'canlı ders', 'zoom'], 'assignment' => ['ödev', 'odev', 'görev', 'proje'],
        ]);

        return $value ? LessonType::from($value) : null;
    }

    /** @return array{0: VideoProviderType, 1: string}|null */
    private function video(string $url): ?array
    {
        $url = trim($url);

        return match (true) {
            (bool) preg_match('~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtube-nocookie\.com/embed/|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $m) => [VideoProviderType::Youtube, $m[1]],
            (bool) preg_match('~^https?://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d+)(?:/([A-Za-z0-9]+))?~i', $url, $m) => [VideoProviderType::Vimeo, $m[1].(isset($m[2]) ? '/'.$m[2] : '')],
            (bool) preg_match('~^https?://(?:iframe|player|video)\.(?:mediadelivery|bunnycdn)\.net/(?:embed|play)/\d+/([A-Za-z0-9-]{36})~i', $url, $m) => [VideoProviderType::Bunny, $m[1]],
            (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $url) => [VideoProviderType::Bunny, $url],
            (bool) preg_match('~^\d{5,12}(?:/[A-Za-z0-9]+)?$~', $url) => [VideoProviderType::Vimeo, $url],
            (bool) preg_match('/^[A-Za-z0-9_-]{11}$/', $url) => [VideoProviderType::Youtube, $url],
            default => null,
        };
    }

    protected function write(array $rows, User $actor, array $context, array $options): ImportResult
    {
        $result = new ImportResult;
        $isAdmin = $actor->hasRole(Role::Admin->value);

        foreach (collect($rows)->groupBy(fn ($r) => $r->plan['slug']) as $key => $group) {
            $first = $group->first();
            $course = $first->plan['course'] ?? null;
            $data = $first->plan['course_data'] ?? [];

            $instructorIds = $data['instructor_ids'] ?? null;
            unset($data['instructor_ids']);

            if (! $course) {
                $course = new Course([
                    'type' => CourseType::Online, 'slug' => $key, 'status' => $data['status'] ?? CourseStatus::Draft, 'price' => $data['price'] ?? 0,
                    'instructor_id' => $instructorIds[0] ?? ($isAdmin ? null : $actor->id),
                ]);
                $course->fill(array_intersect_key($data, array_flip(['title', 'compare_price', 'category_id', 'level', 'summary'])));
                $course->save();
                $result->add(__('Oluşturulan kurs'));
            } else {
                $course->fill($data);
                if ($course->isDirty()) {
                    $course->save();
                }
                $result->add(__('Güncellenen kurs'));
            }
            if ($instructorIds) {
                $course->syncInstructors($instructorIds);
            }

            $byTitle = $course->sections()->get()->keyBy(fn ($s) => mb_strtolower($s->title));
            $sectionOrder = [];
            $lessonOrder = [];
            foreach ($group as $row) {
                $title = (string) ($row->plan['section'] ?? '');
                if ($title === '') {
                    continue;
                }
                $section = $byTitle->get(mb_strtolower($title));
                if (! $section) {
                    $section = $course->sections()->create(['title' => $title, 'sort_order' => 0]);
                    $byTitle->put(mb_strtolower($title), $section);
                    $result->add(__('Eklenen bölüm'));
                }
                $sectionOrder[] = $section->id;

                if (! isset($row->plan['lesson'])) {
                    continue;
                }
                $attrs = $row->plan['lesson'] + ['section_id' => $section->id];
                $lesson = $row->plan['lesson_id'] ? Lesson::find($row->plan['lesson_id']) : null;
                if ($lesson) {
                    $lesson->update($attrs);
                    $result->add(__('Güncellenen ders'));
                } else {
                    $lesson = $course->lessons()->create($attrs + ['sort_order' => 0]);
                    $result->add(__('Eklenen ders'));
                }
                $lessonOrder[$section->id][] = $lesson->id;
            }

            $this->reorder($course, array_values(array_unique($sectionOrder)), $lessonOrder);
        }

        return $result;
    }

    /** Dosyadaki bölüm/ders sırası önce, dosyada olmayanlar mevcut sırayla sonra; ders sırası kurs genelinde ardışık. */
    private function reorder(Course $course, array $sectionIds, array $lessonIds): void
    {
        $sections = $course->sections()->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
        $ordered = array_values(array_unique([...$sectionIds, ...$sections]));
        $n = 0;
        foreach ($ordered as $i => $sectionId) {
            CourseSection::whereKey($sectionId)->update(['sort_order' => $i + 1]);
            $existing = Lesson::where('section_id', $sectionId)->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
            foreach (array_values(array_unique([...($lessonIds[$sectionId] ?? []), ...$existing])) as $lessonId) {
                Lesson::whereKey($lessonId)->update(['sort_order' => ++$n]);
            }
        }
    }
}
