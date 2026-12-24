<?php

use App\Enums\CourseStatus;
use App\Enums\QuestionType;
use App\Enums\VideoProviderType;
use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\User;
use App\Notifications\QueuedResetPassword;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-24 10:00:00'));
    $this->seed(DatabaseSeeder::class);
    // Ayrı geçici kök: Storage::fake('local') ortak klasörü paralel testlerle paylaşır
    $this->importDisk = sys_get_temp_dir().DIRECTORY_SEPARATOR.'morfik-import-'.uniqid();
    Storage::set('local', Storage::build(['driver' => 'local', 'root' => $this->importDisk]));
    Notification::fake();

    $this->admin = User::where('email', 'yonetici@demo.test')->first();
    $this->teacher = User::where('email', 'egitmen@demo.test')->first();
    $this->assistant = User::where('email', 'asistan@demo.test')->first();
    $this->course = Course::where('slug', 'demo-online-kurs')->first();
});

afterEach(function () {
    (new Filesystem)->deleteDirectory($this->importDisk);
});

function importFile(string $content, string $name = 'veri.csv'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $content);
}

/** Yükler, önizlemeye yönlendirmeyi doğrular, jetonu döner. */
function importUpload($test, string $type, string $content, array $extra = [], string $name = 'veri.csv'): string
{
    $response = $test->post(route('admin.imports.upload', $type), ['file' => importFile($content, $name)] + $extra);
    $response->assertSessionHasNoErrors()->assertRedirect();
    preg_match('~/onizleme/([A-Za-z0-9]{40})~', (string) $response->headers->get('Location'), $m);
    expect($m[1] ?? null)->not->toBeNull();

    return $m[1];
}

function bomCsv(array $lines): string
{
    return "\xEF\xBB\xBF".implode("\r\n", $lines)."\r\n";
}

/* ---------------- Kurslar ---------------- */

it('önizleme hiçbir şey yazmaz, onay kursu taslak olarak bölüm ve dersleriyle oluşturur', function () {
    Category::create(['name' => 'Veri Bilimi', 'slug' => 'veri-bilimi']);
    $this->actingAs($this->admin);
    $csv = bomCsv([
        'Kurs;Adres;Bölüm;Ders;Tür;Süre;Video;Önizleme;Açılış günü;Fiyat;Eski fiyat;Kategori;Seviye',
        'Excel ile Veri Analizi;;Giriş;Hoş geldiniz;video;3:20;https://www.youtube.com/watch?v=aqz-KE-bpKQ;evet;;1.499,50;1.999;veri bilimi;başlangıç',
        ';;;Arayüz;video;12:05;https://vimeo.com/76979871;hayır;;;;;',
        ';;Formüller;Temel formüller;metin;8;;;7;;;;',
        ';;;Bunny ders;;1:02:03;https://iframe.mediadelivery.net/embed/123/0b5f3c3e-1111-2222-3333-444455556666;;;;;;',
    ]);

    $courses = Course::count();
    $token = importUpload($this, 'kurslar', $csv);
    expect(Course::count())->toBe($courses);

    $this->get(route('admin.imports.preview', $token))->assertOk()
        ->assertSee('Excel ile Veri Analizi')->assertSee('Hoş geldiniz')->assertSee(__('Yeni'))->assertSee(__('İçe aktar (:n satır)', ['n' => 4]));
    expect(Course::count())->toBe($courses);

    $this->post(route('admin.imports.commit', $token))->assertRedirect(route('admin.imports.preview', $token));
    $course = Course::where('slug', 'excel-ile-veri-analizi')->firstOrFail();
    expect($course->status)->toBe(CourseStatus::Draft)
        ->and($course->price)->toBe(149950)->and($course->compare_price)->toBe(199900)
        ->and($course->category->slug)->toBe('veri-bilimi')->and($course->level)->toBe('baslangic')
        ->and($course->instructor_id)->toBeNull();

    $sections = $course->sections()->orderBy('sort_order')->get();
    expect($sections->pluck('title')->all())->toBe(['Giriş', 'Formüller']);
    $lessons = $course->lessons()->orderBy('sort_order')->get();
    expect($lessons->pluck('title')->all())->toBe(['Hoş geldiniz', 'Arayüz', 'Temel formüller', 'Bunny ders'])
        ->and($lessons[0]->duration_seconds)->toBe(200)->and($lessons[0]->is_preview)->toBeTrue()
        ->and($lessons[0]->video_provider)->toBe(VideoProviderType::Youtube)->and($lessons[0]->video_ref)->toBe('aqz-KE-bpKQ')
        ->and($lessons[1]->video_provider)->toBe(VideoProviderType::Vimeo)->and($lessons[1]->section_id)->toBe($sections[0]->id)
        ->and($lessons[2]->type->value)->toBe('text')->and($lessons[2]->drip_days)->toBe(7)->and($lessons[2]->duration_seconds)->toBe(480)
        ->and($lessons[3]->section_id)->toBe($sections[1]->id)->and($lessons[3]->video_provider)->toBe(VideoProviderType::Bunny)
        ->and($lessons[3]->duration_seconds)->toBe(3723);

    // Sonuç sayfası; ikinci gönderim yeni kayıt açmaz
    $this->get(route('admin.imports.preview', $token))->assertOk()->assertSee(__('Oluşturulan kurs'))->assertSee(__('Eklenen ders'));
    $this->post(route('admin.imports.commit', $token))->assertRedirect();
    expect(Lesson::where('course_id', $course->id)->count())->toBe(4);
});

it('adresle eşleşen kursu günceller: dersi başlıktan bulur, yenisini ekler, hiçbir şey silmez', function () {
    $this->actingAs($this->teacher);
    $before = $this->course->lessons()->count();
    $existing = $this->course->lessons()->where('title', 'Başlarken — ders 2')->first();

    $csv = implode("\n", [
        'course slug,section,lesson,type,duration,preview',
        'demo-online-kurs,Başlarken,Başlarken — ders 2,text,15,yes',
        'demo-online-kurs,Yeni bölüm,Ek ders,video,5:00,no',
    ]);
    $token = importUpload($this, 'kurslar', $csv);
    $this->get(route('admin.imports.preview', $token))->assertOk()->assertSee(__('Güncellenecek'))->assertSee(__('Yeni'));
    $this->post(route('admin.imports.commit', $token));

    $existing->refresh();
    $this->course->refresh();
    expect($existing->type->value)->toBe('text')->and($existing->duration_seconds)->toBe(900)->and($existing->is_preview)->toBeTrue()
        ->and($existing->video_ref)->toBe('dQw4w9WgXcQ') // boş video hücresi mevcut değeri silmez
        ->and($this->course->lessons()->count())->toBe($before + 1)
        ->and($this->course->status)->toBe(CourseStatus::Published) // durum sütunu yoksa korunur
        ->and($this->course->sections()->orderBy('sort_order')->pluck('title')->all())->toBe(['Başlarken', 'Yeni bölüm', 'Temel kavramlar']);
});

it('hatalı satırlar raporlanır, o kursun hiçbir satırı yazılmaz ve hatalar CSV olarak indirilir', function () {
    $this->actingAs($this->admin);
    $csv = bomCsv([
        'Kurs;Bölüm;Ders;Tür;Süre;Video;Fiyat',
        'Hatalı Kurs;B1;D1;video;5;;abc',
        ';;D2;uçak;99:99:99;https://example.com/v;',
        'Sağlam Kurs;B1;D1;video;5;;100',
        'Demo Atölye;B;D;video;;;',
    ]);
    expect(Course::where('slug', 'demo-atolye')->exists())->toBeTrue();

    $token = importUpload($this, 'kurslar', $csv);
    $this->get(route('admin.imports.preview', $token))->assertOk()
        ->assertSee('Fiyat geçersiz: abc')->assertSee('Ders türü tanınmadı: uçak', false)
        ->assertSee('Video bağlantısı tanınmadı', false)->assertSee('yüz yüze bir etkinliğe ait', false)
        ->assertSee(__('İçe aktar (:n satır)', ['n' => 1]));

    $download = $this->get(route('admin.imports.errors', $token))->assertOk();
    $body = $download->streamedContent();
    expect($body)->toStartWith("\xEF\xBB\xBF")->toContain('Hata')->toContain('Fiyat geçersiz')->not->toContain('Sağlam Kurs');

    $this->post(route('admin.imports.commit', $token));
    expect(Course::where('slug', 'hatali-kurs')->exists())->toBeFalse()
        ->and(Course::where('slug', 'saglam-kurs')->exists())->toBeTrue();
});

it('eğitmen yalnız kendi kursunu günceller; yeni kurs ona atanır; asistan içe aktaramaz', function () {
    $other = Course::create(['type' => 'online', 'title' => 'Başkasının kursu', 'slug' => 'baskasinin-kursu', 'price' => 0, 'status' => 'draft']);
    $this->actingAs($this->teacher);
    $csv = "Kurs,Adres,Bölüm,Ders\nBaşkasının kursu,baskasinin-kursu,B,D\nKendi Kursum,,B,D\n";
    $token = importUpload($this, 'kurslar', $csv);
    $this->get(route('admin.imports.preview', $token))->assertSee('Bu kursu düzenleme yetkiniz yok', false);
    $this->post(route('admin.imports.commit', $token));

    expect($other->lessons()->count())->toBe(0)
        ->and(Course::where('slug', 'kendi-kursum')->value('instructor_id'))->toBe($this->teacher->id);

    // Önizleme jetonu yalnız sahibine açılır
    $this->actingAs($this->admin)->get(route('admin.imports.preview', $token))->assertNotFound();

    $this->actingAs($this->assistant);
    $this->get(route('admin.imports.index'))->assertForbidden();
    $this->get(route('admin.imports.create', 'kurslar'))->assertForbidden();
    $this->post(route('admin.imports.upload', 'kurslar'), ['file' => importFile($csv)])->assertForbidden();
});

it('Windows-1254 kodlamalı dosyayı ve sekme ayracını okur; zorunlu sütun yoksa dosyayı reddeder', function () {
    $this->actingAs($this->admin);
    $csv = mb_convert_encoding("Kurs\tBölüm\tDers\nÇalışma Kursu\tGiriş\tİlk ders\n", 'Windows-1254', 'UTF-8');
    $token = importUpload($this, 'kurslar', $csv);
    $this->post(route('admin.imports.commit', $token));
    expect(Course::where('slug', 'calisma-kursu')->value('title'))->toBe('Çalışma Kursu')
        ->and(Lesson::where('title', 'İlk ders')->exists())->toBeTrue();

    $this->post(route('admin.imports.upload', 'kurslar'), ['file' => importFile("Ders;Süre\nA;5\n")])
        ->assertSessionHasErrors('file');
    $this->post(route('admin.imports.upload', 'kurslar'), ['file' => importFile('x', 'veri.pdf')])
        ->assertSessionHasErrors('file');
});

it('vazgeçilen önizleme silinir ve hiçbir şey yazılmaz', function () {
    $this->actingAs($this->admin);
    $token = importUpload($this, 'kurslar', "Kurs;Bölüm;Ders\nVazgeçilen;B;D\n");
    $this->delete(route('admin.imports.discard', $token))->assertRedirect(route('admin.imports.create', 'kurslar'));
    $this->get(route('admin.imports.preview', $token))->assertNotFound();
    $this->post(route('admin.imports.commit', $token))->assertNotFound();
    expect(Course::where('slug', 'vazgecilen')->exists())->toBeFalse();
});

it('2000 satır sınırını aşan dosyayı reddeder', function () {
    $this->actingAs($this->admin);
    $lines = ['Kurs;Bölüm;Ders'];
    for ($i = 1; $i <= 2001; $i++) {
        $lines[] = "Büyük Kurs;B;Ders {$i}";
    }
    $this->post(route('admin.imports.upload', 'kurslar'), ['file' => importFile(implode("\n", $lines))])
        ->assertSessionHasErrors(['file' => __('Dosyada en çok :n veri satırı olabilir. Dosyayı bölerek yükleyin.', ['n' => 2000])]);
    expect(Storage::disk('local')->files('imports'))->toBe([]);
});

it('XLSX dosyasını okur', function () {
    $this->actingAs($this->admin);
    $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
    $writer = new Writer;
    $writer->openToFile($path);
    $writer->addRow(Row::fromValues(['Kurs', 'Bölüm', 'Ders', 'Fiyat']));
    $writer->addRow(Row::fromValues(['Tablo Kursu', 'Giriş', 'Ders 1', 1499.5]));
    $writer->close();

    $file = new UploadedFile($path, 'kurslar.xlsx', null, null, true);
    $response = $this->post(route('admin.imports.upload', 'kurslar'), ['file' => $file])->assertSessionHasNoErrors();
    preg_match('~/onizleme/([A-Za-z0-9]{40})~', (string) $response->headers->get('Location'), $m);
    $this->post(route('admin.imports.commit', $m[1]));
    expect(Course::where('slug', 'tablo-kursu')->value('price'))->toBe(149950);
    @unlink($path);
});

it('örnek dosyalar BOM ile iner ve önizlemesi hatasızdır', function () {
    $this->actingAs($this->admin);
    foreach (['kurslar' => 4, 'kullanicilar' => 2] as $type => $rows) {
        $body = $this->get(route('admin.imports.template', $type))->assertOk()->streamedContent();
        expect($body)->toStartWith("\xEF\xBB\xBF");
        $token = importUpload($this, $type, $body);
        $this->get(route('admin.imports.preview', $token))->assertOk()->assertSee(__('İçe aktar (:n satır)', ['n' => $rows]));
    }
    $quiz = Quiz::where('course_id', $this->course->id)->firstOrFail();
    $body = $this->get(route('admin.imports.template', 'sinav-sorulari'))->streamedContent();
    $token = importUpload($this, 'sinav-sorulari', $body, ['quiz_id' => $quiz->id]);
    $this->get(route('admin.imports.preview', $token))->assertOk()->assertSee(__('İçe aktar (:n satır)', ['n' => 4]));
    $this->get(route('admin.imports.index'))->assertOk()->assertSee(__('Kurslar ve müfredat'))->assertSee(__('Kullanıcılar'));
});

/* ---------------- Sınav soruları ---------------- */

it('sınava soru ekler, aynı metinli soruyu yerinde günceller ve hatalı satırı atlar', function () {
    $quiz = Quiz::where('course_id', $this->course->id)->firstOrFail();
    $first = $quiz->questions()->where('body', 'İlk soru?')->first();
    $optionIds = $first->options()->orderBy('id')->pluck('id')->all();
    $count = $quiz->questions()->count();

    $this->actingAs($this->teacher);
    $csv = bomCsv([
        'Tip;Soru;A;B;C;D;Doğru;Puan;Açıklama',
        'tek;Başkent?;İstanbul;Ankara;İzmir;;B;2;Çünkü',
        'çok;Asallar?;2;4;5;;A,C;3;',
        'doğru-yanlış;Su ıslaktır.;;;;;D;1;',
        'açık;Kendinizi anlatın.;;;;;;5;',
        ';İlk soru?;Yeni doğru;Yeni yanlış;;;A;4;',
        'tek;Boş şık?;X;;;;B;1;',
        'tek;İki doğru?;X;Y;;;A,B;1;',
    ]);

    $token = importUpload($this, 'sinav-sorulari', $csv, ['quiz_id' => $quiz->id]);
    expect($quiz->questions()->count())->toBe($count);
    $this->get(route('admin.imports.preview', $token))->assertOk()
        ->assertSee('Doğru cevap boş bir seçeneği gösteriyor: B', false)->assertSee('Tek seçimli soruda bir doğru cevap olmalı', false);

    $this->post(route('admin.imports.commit', $token));
    expect($quiz->questions()->count())->toBe($count + 4);

    $single = $quiz->questions()->where('body', 'Başkent?')->first();
    expect($single->type)->toBe(QuestionType::Single)->and($single->points)->toBe(2)->and($single->explanation)->toBe('Çünkü')
        ->and($single->options()->where('is_correct', true)->value('body'))->toBe('Ankara');
    $multi = $quiz->questions()->where('body', 'Asallar?')->first();
    expect($multi->type)->toBe(QuestionType::Multiple)->and($multi->options()->where('is_correct', true)->pluck('body')->all())->toBe(['2', '5']);
    expect($quiz->questions()->where('body', 'Su ıslaktır.')->first()->type)->toBe(QuestionType::TrueFalse)
        ->and($quiz->questions()->where('body', 'Kendinizi anlatın.')->first()->options()->count())->toBe(0);

    $first->refresh();
    expect($first->points)->toBe(4)->and($first->options()->orderBy('id')->pluck('id')->all())->toBe($optionIds)
        ->and($first->options()->orderBy('id')->pluck('body')->all())->toBe(['Yeni doğru', 'Yeni yanlış']);
});

it('başka eğitmenin sınavına soru aktarılamaz; kullanıcı içe aktarma yalnız yöneticiye açık', function () {
    $quiz = Quiz::where('course_id', $this->course->id)->firstOrFail();
    $other = User::factory()->create()->assignRole('egitmen');
    $this->actingAs($other);
    $this->post(route('admin.imports.upload', 'sinav-sorulari'), ['file' => importFile("Soru;A;B;Doğru\nX;a;b;A\n"), 'quiz_id' => $quiz->id])->assertForbidden();
    $this->get(route('admin.imports.create', 'sinav-sorulari'))->assertOk()->assertDontSee($quiz->title);

    $this->actingAs($this->teacher);
    $this->get(route('admin.imports.create', 'kullanicilar'))->assertForbidden();
    $this->post(route('admin.imports.upload', 'kullanicilar'), ['file' => importFile("E-posta\na@b.test\n")])->assertForbidden();
});

/* ---------------- Kullanıcılar ---------------- */

it('kullanıcıları ekler/günceller, rolü sessizce yükseltmez ve varsayılan olarak e-posta göndermez', function () {
    $existing = User::factory()->create(['email' => 'mevcut@example.test', 'name' => 'Eski Ad', 'phone' => null])->assignRole('ogrenci');
    $this->actingAs($this->admin);
    $csv = bomCsv([
        'Ad Soyad;E-posta;Telefon;Rol;Kurslar',
        'Yeni Öğrenci;YENI@example.test;0533 111 22 33;;demo-online-kurs',
        'Yeni Ad;mevcut@example.test;0544 000 00 00;yönetici;',
        ';eğitmen@yok;;;',
        'Biri;baska@example.test;;;olmayan-kurs',
    ]);

    $users = User::count();
    $token = importUpload($this, 'kullanicilar', $csv);
    expect(User::count())->toBe($users);
    $this->get(route('admin.imports.preview', $token))->assertOk()
        ->assertSee('Rol değiştirilmedi', false)->assertSee('Kurs bulunamadı: olmayan-kurs', false)->assertSee('E-posta geçersiz', false)
        ->assertSee(__('Yeni hesaplara parola sıfırlama bağlantısı gönder'));

    $this->post(route('admin.imports.commit', $token));
    $new = User::where('email', 'yeni@example.test')->firstOrFail();
    expect($new->hasRole('ogrenci'))->toBeTrue()->and($new->hasVerifiedEmail())->toBeTrue()->and($new->phone)->toBe('0533 111 22 33')
        ->and(Enrollment::where('user_id', $new->id)->where('course_id', $this->course->id)->where('status', 'active')->exists())->toBeTrue();

    $existing->refresh();
    expect($existing->name)->toBe('Yeni Ad')->and($existing->phone)->toBe('0544 000 00 00')
        ->and($existing->hasRole('yonetici'))->toBeFalse()->and($existing->hasRole('ogrenci'))->toBeTrue()
        ->and(User::where('email', 'baska@example.test')->exists())->toBeFalse();

    $this->get(route('admin.imports.preview', $token))->assertSee('Rol değiştirilmedi', false);
    Notification::assertNothingSent();
});

it('seçilirse yalnız yeni hesaplara parola bağlantısı kuyruğa alınır', function () {
    $existing = User::factory()->create(['email' => 'mevcut@example.test'])->assignRole('ogrenci');
    $this->actingAs($this->admin);
    $token = importUpload($this, 'kullanicilar', "email,name,role\nyeni1@example.test,Bir,egitmen\nmevcut@example.test,,\n");
    $this->post(route('admin.imports.commit', $token), ['send_reset' => '1']);

    $new = User::where('email', 'yeni1@example.test')->firstOrFail();
    expect($new->hasRole('egitmen'))->toBeTrue()->and($new->instructorProfile)->not->toBeNull();
    Notification::assertSentTo($new, QueuedResetPassword::class);
    Notification::assertNotSentTo($existing, QueuedResetPassword::class);
});

it('öğrenci sayfasındaki elle erişim verme ortak eylemle çalışır', function () {
    $student = User::factory()->create()->assignRole('ogrenci');
    $this->actingAs($this->admin)->post(route('admin.students.grant', $student), ['course_id' => $this->course->id])->assertRedirect();
    expect(Enrollment::where('user_id', $student->id)->where('course_id', $this->course->id)->where('source', 'manual')->where('status', 'active')->count())->toBe(1);
});
