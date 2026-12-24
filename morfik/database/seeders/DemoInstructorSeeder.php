<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\InstructorProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** Yalnız yerel demo: örnek eğitmenler, biyografiler ve kurs atamaları. Fotoğraflar stok (docs/09). */
class DemoInstructorSeeder extends Seeder
{
    public function run(): void
    {
        $defs = [
            ['egitmen@demo.test', 'Ece Demir', 'ece-demir', 'Klinik psikolog ve yazar', 'Stres yönetimi, Mindfulness, Alışkanlık değişimi', 'egitmen-2.jpg', true,
                "Ece Demir, on beş yılı aşkın süredir bireylerle ve kurumlarla çalışan bir klinik psikolog ve yazardır. Odak alanı, gündelik stresin ve tükenmişliğin sürdürülebilir alışkanlıklarla yönetilmesidir.\n\nÇalışmalarında bilimsel temelli yöntemleri sade bir dille anlatmayı, katılımcıların eğitimden ertesi gün uygulayabileceği küçük adımlara dönüştürmeyi hedefler. Üç kitabın yazarıdır.",
                ['kisisel-gelisim']],
            ['selin.aksoy@demo.test', 'Selin Aksoy', 'selin-aksoy', 'Diyetisyen ve yaşam koçu', 'Sağlıklı beslenme, Nefes teknikleri, Yaşam dengesi', 'egitmen-1.jpg', true,
                "Selin Aksoy, beslenme ve yaşam tarzı danışmanlığı alanında on yıldır çalışan bir diyetisyendir. Bireysel danışmanlıkların yanı sıra şirketlerde sağlıklı yaşam programları yürütür.\n\nEğitimlerinde teoriyi gündelik hayatın içinden örneklerle birleştirir; uygulaması kolay, sürdürülebilir bir yaklaşım savunur.",
                ['saglik-yasam']],
            ['murat.kaya@demo.test', 'Murat Kaya', 'murat-kaya', 'Proje yöneticisi ve kurumsal eğitmen', 'Proje yönetimi, Etkili sunum, Liderlik', 'egitmen-3.jpg', true,
                "Murat Kaya, teknoloji ve üretim sektörlerinde yirmi yıla yakın proje yönetimi deneyimine sahiptir. Son yıllarda kurumsal eğitmen olarak ekiplere planlama, iletişim ve sunum becerileri kazandırmaktadır.\n\nKatılımcılar için karmaşık konuları net çerçevelere indirger ve her oturumu uygulamalı çalışmalarla zenginleştirir.",
                ['mesleki-beceriler']],
            ['burak.tunc@demo.test', 'Burak Tunç', 'burak-tunc', 'Yazar ve yaratıcılık eğitmeni', 'Yaratıcı yazarlık, Hikâye anlatımı, Yaratıcı düşünce', 'egitmen-4.jpg', false,
                "Burak Tunç, öyküleri ve atölye çalışmalarıyla tanınan bir yazar ve eğitmendir. Yaratıcı yazarlık ve hikâye anlatımı üzerine yıllardır küçük gruplarla çalışmaktadır.",
                []],
        ];

        foreach ($defs as $i => [$email, $name, $slug, $headline, $spec, $photo, $featured, $bio, $cats]) {
            $user = User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => Hash::make('password'), 'email_verified_at' => now(), 'phone' => '0533 000 00 00']);
            $user->syncRoles(['egitmen']);
            InstructorProfile::updateOrCreate(['user_id' => $user->id], [
                'slug' => $slug, 'headline' => $headline, 'specialties' => $spec, 'bio' => $bio, 'photo_path' => 'seed/'.$photo,
                'linkedin' => 'https://www.linkedin.com/', 'website' => 'https://example.com/', 'is_public' => true, 'is_featured' => $featured, 'sort_order' => 1 + $i,
            ]);
            foreach ($cats as $cat) {
                Course::whereHas('category', fn ($q) => $q->where('slug', $cat))->update(['instructor_id' => $user->id]);
            }
            if ($slug === 'burak-tunc') {
                Course::whereIn('slug', ['yaratici-yazarlik-atolyesi', 'yaratici-dusunce-hafta-sonu-kampi'])->update(['instructor_id' => $user->id]);
            }
        }

        // Canlı eğitimlerin gerçek eğitmeni (data/live_trainings.json "instructor" = profil slug'ı); kategori atamasından sonra
        $rows = json_decode((string) file_get_contents(database_path('seeders/data/live_trainings.json')), true);
        foreach ($rows as $r) {
            $profile = isset($r['instructor']) ? InstructorProfile::where('slug', $r['instructor'])->first() : null;
            if ($profile) {
                Course::where('slug', $r['slug'])->update(['instructor_id' => $profile->user_id]);
            }
        }

        // Toplu update model olayı tetiklemez: eğitmen listesi sorumluya göre yeniden kurulur
        Course::withTrashed()->whereNotNull('instructor_id')->get()->each(fn (Course $c) => $c->syncInstructors([$c->instructor_id]));

        // Ortak eğitmenli örnek kurs (data/demo_co_instructors.json; ilk e-posta sorumlu)
        $co = json_decode((string) file_get_contents(database_path('seeders/data/demo_co_instructors.json')), true);
        foreach ($co as $r) {
            $course = Course::where('slug', $r['course'])->first();
            $ids = collect($r['instructors'])->map(fn ($e) => User::where('email', $e)->value('id'))->filter()->values()->all();
            if ($course && $ids) {
                $course->syncInstructors($ids);
            }
        }
    }
}
