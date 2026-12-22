<?php

namespace Database\Seeders;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Enums\ReviewStatus;
use App\Models\Category;
use App\Models\ConsultingPackage;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Faq;
use App\Models\Lesson;
use App\Models\Product;
use App\Models\Review;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * YALNIZ YEREL: siteyi dolu göstermek için ek örnek katalog (kurs, atölye, paket, kitap, yorum, SSS).
 * Canlıya gitmez (DatabaseSeeder yalnız yerelde DemoSeeder'ı çağırır). İdempotent.
 */
class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::where('email', 'egitmen@demo.test')->firstOrFail();
        $cats = $this->categories();
        $students = $this->students();

        $courses = $this->onlineCourses($cats, $teacher);
        $events = $this->events($cats, $teacher);
        $this->events_tickets($events, $students);
        $this->liveTrainings($cats, $teacher);
        $this->reviews($courses, $students);
        $this->consulting();
        $this->books();
        $this->faqs();
        $this->homeTexts();
    }

    /** @return array<string, Category> */
    private function categories(): array
    {
        $out = [];
        foreach ([['kisisel-gelisim', 'Kişisel Gelişim'], ['mesleki-beceriler', 'Mesleki Beceriler'], ['saglik-yasam', 'Sağlık ve Yaşam']] as $i => [$slug, $name]) {
            $out[$slug] = Category::firstOrCreate(['slug' => $slug], ['name' => $name, 'description' => $name.' alanındaki eğitimler.', 'image_path' => 'seed/kategori-'.$slug.'.jpg', 'sort_order' => 10 + $i]);
        }

        return $out;
    }

    /** @return list<User> */
    private function students(): array
    {
        $names = ['Elif Kaya', 'Mehmet Demir', 'Zeynep Arslan', 'Burak Şahin', 'Selin Çelik', 'Can Aydın', 'Derya Koç', 'Emre Yıldız'];

        return array_map(function ($name, $i) {
            $user = User::firstOrCreate(['email' => 'ogrenci'.($i + 2).'@demo.test'], ['name' => $name, 'password' => Hash::make('password'), 'email_verified_at' => now(), 'phone' => '0533 000 00 0'.($i + 2)]);
            $user->syncRoles(['ogrenci']);

            return $user;
        }, $names, array_keys($names));
    }

    /** @return list<Course> */
    private function onlineCourses(array $cats, User $teacher): array
    {
        $defs = [
            ['etkili-iletisim-becerileri', 'Etkili İletişim Becerileri', 'kisisel-gelisim', 1450, 1900, 'Dinleme, ikna ve zor konuşmalarda net kalma teknikleri.', true],
            ['zaman-yonetimi-ve-odaklanma', 'Zaman Yönetimi ve Odaklanma', 'kisisel-gelisim', 980, null, 'Günlük planlama, önceliklendirme ve dikkat dağıtıcılarla baş etme.', true],
            ['sunum-ve-topluluk-karsisinda-konusma', 'Sunum ve Topluluk Karşısında Konuşma', 'mesleki-beceriler', 1750, 2200, 'Etkileyici sunum kurgusu, beden dili ve heyecan yönetimi.', true],
            ['proje-yonetimine-giris', 'Proje Yönetimine Giriş', 'mesleki-beceriler', 2100, null, 'Kapsam, takvim ve ekip yönetimi için uygulamalı temel bilgiler.', false],
            ['stres-yonetimi-ve-nefes', 'Stres Yönetimi ve Nefes Teknikleri', 'saglik-yasam', 890, null, 'Gündelik stresi azaltan basit nefes ve gevşeme çalışmaları.', true],
            ['saglikli-beslenme-temelleri', 'Sağlıklı Beslenme Temelleri', 'saglik-yasam', 1200, 1500, 'Dengeli tabak, etiket okuma ve haftalık menü planlama.', false],
            ['yaratici-yazarlik-atolyesi', 'Yaratıcı Yazarlık: İlk Sayfadan Hikâyeye', 'kisisel-gelisim', 1350, null, 'Karakter, sahne ve kurgu kurmaya adım adım giriş.', false],
        ];

        $out = [];
        foreach ($defs as $i => [$slug, $title, $cat, $price, $compare, $summary, $featured]) {
            $course = Course::firstOrCreate(['slug' => $slug], [
                'type' => CourseType::Online, 'title' => $title, 'summary' => $summary,
                'description' => "<p>{$summary}</p><p>Bu eğitim yerel geliştirme için hazırlanmış örnek içeriktir; gerçek metin panelden girilir.</p><h2>Neler öğreneceksiniz?</h2><ul><li>Temel kavramlar ve pratik örnekler</li><li>Kendi hızınızda uygulama</li><li>Kısa görevler ve değerlendirme</li></ul>",
                'category_id' => $cats[$cat]->id, 'instructor_id' => $teacher->id, 'price' => $price * 100, 'compare_price' => $compare ? $compare * 100 : null,
                'cover_path' => 'seed/kurs-online.jpg', 'status' => CourseStatus::Published, 'is_featured' => $featured, 'level' => ['baslangic', 'orta', 'baslangic'][$i % 3],
                'duration_minutes' => 120 + $i * 25, 'in_subscription' => $i % 2 === 0, 'published_at' => now()->subDays(40 - $i * 4),
            ]);
            if ($course->lessons()->count() === 0) {
                foreach (['Giriş ve hedefler', 'Uygulama'] as $s => $sectionTitle) {
                    $section = CourseSection::create(['course_id' => $course->id, 'title' => $sectionTitle, 'sort_order' => $s]);
                    foreach (range(1, 3) as $l) {
                        Lesson::create(['course_id' => $course->id, 'section_id' => $section->id, 'title' => "{$sectionTitle} — ders {$l}", 'type' => 'video', 'video_provider' => 'youtube', 'video_ref' => 'dQw4w9WgXcQ', 'duration_seconds' => 480 + $l * 90, 'is_preview' => $s === 0 && $l === 1, 'sort_order' => $s * 10 + $l]);
                    }
                }
            }
            $out[] = $course;
        }

        return $out;
    }

    /** @return list<Course> */
    private function events(array $cats, User $teacher): array
    {
        $defs = [
            ['farkindalik-ve-meditasyon-atolyesi', 'Farkındalık ve Meditasyon Atölyesi', 'saglik-yasam', 900, 'Tam gün: nefes, beden taraması ve kısa meditasyon pratikleri.', 'seed/atolye.jpg', [[9, 12], [23, 12], [51, 12]]],
            ['etkili-sunum-yuz-yuze-egitim', 'Etkili Sunum — Yüz Yüze Eğitim', 'mesleki-beceriler', 2400, 'Küçük grupla canlı sunum provası ve birebir geri bildirim.', 'seed/etkinlik.jpg', [[16, 8], [44, 8]]],
            ['yaratici-dusunce-hafta-sonu-kampi', 'Yaratıcı Düşünce Hafta Sonu Kampı', 'kisisel-gelisim', 3600, 'İki gün süren yoğun atölye: fikir üretme, prototipleme ve paylaşım.', 'seed/atolye.jpg', [[30, 20], [65, 20]]],
        ];

        $out = [];
        foreach ($defs as [$slug, $title, $cat, $price, $summary, $cover, $sessions]) {
            $event = Course::firstOrCreate(['slug' => $slug], [
                'type' => CourseType::InPerson, 'title' => $title, 'summary' => $summary,
                'description' => "<p>{$summary}</p><p>Yerel geliştirme için örnek etkinliktir; mekân, program ve katılım koşulları panelden girilir.</p>",
                'category_id' => $cats[$cat]->id, 'instructor_id' => $teacher->id, 'price' => $price * 100, 'location' => 'Lefkoşa',
                'cover_path' => $cover, 'status' => CourseStatus::Published, 'is_featured' => true, 'published_at' => now()->subDays(20),
            ]);
            if ($event->sessions()->count() === 0) {
                foreach ($sessions as [$days, $capacity]) {
                    $start = now()->addDays($days)->setTime(10, 0);
                    CourseSession::create(['course_id' => $event->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours($price > 3000 ? 30 : 6), 'venue' => 'Lefkoşa — Kültür Merkezi', 'capacity' => $capacity]);
                }
            }
            $out[] = $event;
        }

        return $out;
    }

    /** Canlı online eğitimler (tek oturum, akşam 19:00–22:00). Fiyatlar geçici demo; toplantı bağlantısı panelden girilir. */
    private function liveTrainings(array $cats, User $teacher): void
    {
        $rows = json_decode((string) file_get_contents(database_path('seeders/data/live_trainings.json')), true);
        foreach ($rows as $i => $r) {
            $course = Course::firstOrCreate(['slug' => $r['slug']], [
                'type' => CourseType::InPerson, 'is_live_online' => true, 'title' => $r['title'], 'summary' => $r['summary'],
                'description' => '<p>'.e($r['summary']).'</p><p>Eğitim tek oturumda, canlı ve online yapılır. Katılım bağlantısı başlamadan kısa süre önce Panelim › Biletlerim\'de görünür.</p>',
                'category_id' => $cats['kisisel-gelisim']->id, 'instructor_id' => $teacher->id, 'price' => $r['price'] * 100,
                'cover_path' => $r['image'], 'status' => CourseStatus::Published, 'is_featured' => true, 'published_at' => now()->subDays(5), 'sort_order' => 20 + $i,
            ]);
            if ($course->sessions()->count() === 0) {
                $start = now()->addDays($r['days'])->setTime(19, 0);
                CourseSession::create(['course_id' => $course->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(3), 'capacity' => 40]);
            }
        }
    }

    /** Doluluk görünümü: bir oturum dolu (bekleme listesi), biri "az yer kaldı". */
    private function events_tickets(array $events, array $students): void
    {
        $sessions = $events[0]->sessions()->orderBy('starts_at')->get();
        $fill = [[$sessions[0], 12], [$sessions[1], 9], [$events[1]->sessions()->orderBy('starts_at')->first(), 5]];
        foreach ($fill as [$session, $count]) {
            if ($session->tickets()->exists()) {
                continue;
            }
            for ($i = 0; $i < $count; $i++) {
                $user = $students[$i % count($students)];
                if ($i >= count($students)) {
                    $user = User::firstOrCreate(['email' => "katilimci{$session->id}-{$i}@demo.test"], ['name' => 'Katılımcı '.($i + 1), 'password' => Hash::make('password'), 'email_verified_at' => now()]);
                }
                Ticket::firstOrCreate(['user_id' => $user->id, 'course_session_id' => $session->id], ['code' => strtoupper(Str::random(10))]);
            }
        }
    }

    private function reviews(array $courses, array $students): void
    {
        $texts = ['Çok açık ve uygulanabilir anlatım, tavsiye ederim.', 'Kısa derslerle ilerlemek çok rahat oldu.', 'Beklentimin üzerinde bir eğitimdi.', 'Örnekler gerçek hayattan, hemen uyguladım.', 'Eğitmenin soru yanıtları çok yardımcı oldu.', 'Fiyatına göre çok değerli içerik.'];
        foreach ($courses as $i => $course) {
            foreach (array_slice($students, 0, 2 + $i % 3) as $j => $student) {
                Enrollment::firstOrCreate(['user_id' => $student->id, 'course_id' => $course->id, 'source' => 'purchase'], ['status' => 'active', 'starts_at' => now()->subDays(15)]);
                Review::firstOrCreate(['user_id' => $student->id, 'course_id' => $course->id], ['rating' => 4 + (($i + $j) % 2), 'body' => $texts[($i + $j) % count($texts)], 'status' => ReviewStatus::Approved]);
            }
        }
    }

    private function consulting(): void
    {
        // Gerçek paket listesi; fiyatlar geçici demo fiyat (₺, panelden değiştirilir). Var olan paket ezilmez.
        $packages = json_decode((string) file_get_contents(database_path('seeders/data/consulting_packages.json')), true);
        foreach ($packages as $i => $p) {
            ConsultingPackage::firstOrCreate(['slug' => $p['slug']], [
                'title' => $p['title'], 'category' => $p['category'] ?? 'danismanlik', 'subgroup' => $p['subgroup'] ?? null, 'description' => $p['description'], 'sessions_count' => $p['sessions_count'],
                'duration_minutes' => $p['duration_minutes'], 'price' => $p['price'] * 100, 'validity_days' => $p['validity_days'],
                'delivery' => $p['delivery'], 'locations' => $p['locations'] ?: null, 'session_plan' => $p['session_plan'] ?? null,
                'image_path' => $p['image_path'], 'sort_order' => 10 + $i,
            ]);
        }
    }

    /** Mağaza: e-kitaplar (demo PDF'li, satın alınabilir), bir dijital kitapçık, fiziksel ürün olarak farklı taşlardan pandüller. */
    private function books(): void
    {
        $pdf = $this->demoPdf();
        foreach ([['Zihin ve Alışkanlıklar', 290], ['Küçük Adımlarla Büyük Değişim', 240], ['Sakin Kalmanın Sanatı', 260], ['Odaklı Çalışma Rehberi', 220]] as $i => [$title, $price]) {
            Product::firstOrCreate(['slug' => Str::slug($title, '-', 'tr')], [
                'title' => $title, 'type' => 'digital', 'is_book' => true, 'author' => 'Morfik Portal Yayınları',
                'summary' => 'Örnek e-kitap; gerçek açıklama ve dosya panelden girilir.', 'description' => "Demo e-kitap açıklaması.\nGerçek içerik Yönetim › Ürünler'den yüklenir.",
                'price' => $price * 100, 'cover_path' => 'seed/kitap.jpg', 'sort_order' => 10 + $i] + $pdf);
        }

        Product::firstOrCreate(['slug' => 'farkindalik-calisma-kitapcigi'], [
            'title' => 'Farkındalık Çalışma Kitapçığı', 'type' => 'digital', 'summary' => '30 günlük yazılı egzersizler (PDF).',
            'description' => "Her gün için kısa bir soru ve uygulama.\nYazdırıp kullanabilirsiniz.", 'price' => 15000, 'cover_path' => 'seed/kategori-kisisel-gelisim.jpg', 'sort_order' => 30,
        ] + $pdf);

        Product::firstOrCreate(['slug' => 'ametist-pandul'], [
            'title' => 'Ametist Pandül', 'type' => 'physical', 'summary' => 'Doğal ametist uçlu, zincirli pandül.',
            'description' => "Altıgen kesim doğal ametist uç, yaklaşık 3 cm; gümüş renkli zincir yaklaşık 20 cm.\nHer taş doğaldır; renk ve damar fotoğraftan farklı olabilir.\nKese ve koruyucu kutusunda gönderilir.",
            'price' => 65000, 'compare_price' => 75000, 'stock' => 12, 'cover_path' => 'seed/pandul.jpg', 'sort_order' => 40,
        ]);

        foreach ([
            ['akik', 'Akik Pandül', 'Doğal akik (karneol) taşlı, zincirli pandül.', 'Damla biçimli doğal akik taş, yaklaşık 3 cm; altın renkli zincir yaklaşık 20 cm.', 55000, 10],
            ['obsidyen', 'Obsidyen Pandül', 'Doğal obsidyen uçlu, ince zincirli pandül.', 'Altıgen kesim doğal obsidyen uç, yaklaşık 2 cm; ince zincir yaklaşık 20 cm.', 60000, 8],
            ['dumanli-kuvars', 'Dumanlı Kuvars Pandül', 'Doğal dumanlı kuvars uçlu, ipli pandül.', 'Konik kesim doğal dumanlı kuvars uç, yaklaşık 2,5 cm; ip yaklaşık 25 cm.', 55000, 10],
        ] as $i => [$key, $title, $summary, $size, $price, $stock]) {
            Product::firstOrCreate(['slug' => $key.'-pandul'], [
                'title' => $title, 'type' => 'physical', 'summary' => $summary,
                'description' => $size."\nHer taş doğaldır; renk ve damar fotoğraftan farklı olabilir.\nKese ve koruyucu kutusunda gönderilir.",
                'price' => $price, 'stock' => $stock, 'cover_path' => 'seed/pandul-'.$key.'.jpg', 'sort_order' => 41 + $i,
            ]);
        }
    }

    /** Yerel demo için özel diske küçük bir PDF yazar (yoksa). */
    private function demoPdf(): array
    {
        $path = 'products/demo-e-kitap.pdf';
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        if (! $disk->exists($path)) {
            $disk->put($path, \Barryvdh\DomPDF\Facade\Pdf::loadHTML('<h1 style="font-family:DejaVu Sans">Morfik Portal — Demo e-kitap</h1><p style="font-family:DejaVu Sans">Bu dosya yerel deneme içindir.</p>')->output());
        }

        return ['file_path' => $path, 'file_name' => 'demo-e-kitap.pdf', 'file_size' => $disk->size($path)];
    }

    private function faqs(): void
    {
        foreach ([
            ['Sertifika', 'Sertifikayı nasıl alırım?', 'Eğitimin tüm derslerini ve varsa sınavlarını tamamlayınca sertifikanız otomatik oluşur; panelinizden PDF olarak indirebilirsiniz.'],
            ['Satın alma', 'Faturamı nasıl alırım?', 'Fatura bilgilerinizi ödeme adımında girersiniz; faturanız e-posta ile iletilir.'],
            ['Etkinlikler', 'Kontenjan doluysa ne yapabilirim?', 'Etkinlik sayfasından bekleme listesine katılabilirsiniz; yer açılırsa 24 saat süreyle size ayrılır ve e-postayla haber verilir.'],
        ] as $i => [$cat, $q, $a]) {
            Faq::firstOrCreate(['question' => $q], ['category' => $cat, 'answer' => $a, 'sort_order' => 20 + $i]);
        }
    }

    /** Yalnız yerel: ana sayfadaki [yer tutucu] metinleri örnek metinle doldurur (canlıda yer tutucu kalır, panelden girilir). */
    private function homeTexts(): void
    {
        $hero = \App\Models\HomeBlock::where('type', 'hero')->first();
        if ($hero && str_contains((string) $hero->title, '[')) {
            $texts = [
                ['Öğrenmenin yeni yolu', 'Kendi hızınızda öğrenin', 'Uzman eğitmenlerden online kurslar; ömür boyu erişim ve sertifika.'],
                ['Yüz yüze etkinlikler', 'Birlikte öğrenmenin keyfi', 'Atölye ve seminerlerde küçük gruplarla uygulamalı çalışın.'],
                ['Bireysel danışmanlık', 'Size özel rehberlik', 'Hedefinize uygun birebir görüşmelerle yolunuzu netleştirin.'],
                ['Etkinlik takvimi', 'Yaklaşan tarihleri kaçırmayın', 'Kontenjanlar sınırlı; yerinizi şimdiden ayırtın.'],
            ];
            $settings = $hero->settings;
            foreach ($settings['slides'] as $i => &$slide) {
                [$slide['eyebrow'], $slide['title'], $slide['text']] = $texts[$i];
            }
            unset($slide);
            $hero->update(['title' => $texts[0][1], 'settings' => $settings]);
        }
        \App\Models\HomeBlock::where('type', 'consulting')->get()->each(function ($b) {
            if (str_contains((string) ($b->settings['text'] ?? ''), '[')) {
                $b->update(['settings' => ['text' => 'Hedeflerinize uygun, birebir ve online görüşmelerle ilerleyin.']]);
            }
        });
    }
}
