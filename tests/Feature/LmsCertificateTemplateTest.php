<?php

use App\Actions\Certificates\IssueCertificate;
use App\Enums\CertificateLayout;
use App\Enums\CertificateOrientation;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Course;
use App\Models\User;
use App\Services\Learning\CertificatePdf;
use Database\Seeders\ProductionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(ProductionSeeder::class);
    Storage::fake('local');
    Storage::fake('public_uploads');
    $this->admin = User::factory()->create()->assignRole('yonetici');
    $this->teacher = User::factory()->create(['name' => 'Deniz Hoca'])->assignRole('egitmen');
    $this->student = User::factory()->create(['name' => 'Ayşe Çağlar'])->assignRole('ogrenci');
    $this->course = Course::factory()->create(['instructor_id' => $this->teacher->id, 'duration_minutes' => 150]);
    $this->default = CertificateTemplate::where('is_default', true)->firstOrFail();
});

function certTplPayload(array $over = []): array
{
    return $over + [
        'name' => 'Etkinlik şablonu', 'layout' => 'modern', 'orientation' => 'portrait',
        'primary_color' => 'accent', 'accent_color' => 'brand_dark', 'title' => 'Katılım Belgesi',
        'intro_text' => 'Sayın {ad_soyad}', 'body_text' => '{kurs} eğitimine ({sure}) katılmıştır. Eğitmen: {egitmen}',
        'signer1_name' => 'Ali Veli', 'signer1_title' => 'Kurucu', 'show_logo' => '1', 'show_qr' => '0',
    ];
}

it('seed tek varsayılan şablonu eski görünümle oluşturur ve tekrar çalışınca ezmez', function () {
    expect(CertificateTemplate::count())->toBe(1)
        ->and($this->default->layout)->toBe(CertificateLayout::Classic)
        ->and($this->default->orientation)->toBe(CertificateOrientation::Landscape)
        ->and($this->default->title)->toBe('Başarı Sertifikası')
        ->and($this->default->show_qr)->toBeTrue();

    $this->default->update(['title' => 'Değiştirildi']);
    $this->seed(ProductionSeeder::class);
    expect(CertificateTemplate::count())->toBe(1)->and($this->default->fresh()->title)->toBe('Değiştirildi');
});

it('yönetici şablon listeler, oluşturur (görsellerle), düzenler', function () {
    $this->actingAs($this->admin);
    $this->get('/yonetim/sertifika-sablonlari')->assertOk()->assertSee('Standart sertifika')->assertSee('Varsayılan');
    $this->get('/yonetim/sertifika-sablonlari/yeni')->assertOk()->assertSee('{ad_soyad}')->assertSee('{egitmen}');

    $this->post('/yonetim/sertifika-sablonlari', certTplPayload([
        'background' => UploadedFile::fake()->image('arka.jpg', 1200, 850),
        'signer1_signature' => UploadedFile::fake()->image('imza.png', 300, 100),
    ]))->assertRedirect()->assertSessionHasNoErrors();

    $tpl = CertificateTemplate::where('name', 'Etkinlik şablonu')->firstOrFail();
    expect($tpl->is_default)->toBeFalse()
        ->and($tpl->layout)->toBe(CertificateLayout::Modern)
        ->and($tpl->show_qr)->toBeFalse()
        ->and($tpl->background_path)->toStartWith('certificates/');
    Storage::disk('public_uploads')->assertExists($tpl->background_path);
    Storage::disk('public_uploads')->assertExists($tpl->signer1_signature_path);

    $this->get('/yonetim/sertifika-sablonlari/'.$tpl->id)->assertOk()->assertSee('Katılım Belgesi');
    $old = $tpl->background_path;
    $this->put('/yonetim/sertifika-sablonlari/'.$tpl->id, certTplPayload(['title' => 'Yeni Başlık', 'remove_background' => '1']))->assertSessionHasNoErrors();
    expect($tpl->fresh()->title)->toBe('Yeni Başlık')->and($tpl->fresh()->background_path)->toBeNull();
    Storage::disk('public_uploads')->assertMissing($old);
});

it('renk paletten seçilir; serbest hex ve bilinmeyen yerleşim reddedilir', function () {
    $this->actingAs($this->admin)
        ->post('/yonetim/sertifika-sablonlari', certTplPayload(['primary_color' => '#ff0000', 'layout' => 'neon']))
        ->assertSessionHasErrors(['primary_color', 'layout']);
    expect(CertificateTemplate::count())->toBe(1);
});

it('şablonları yalnız yönetici yönetir', function () {
    foreach ([$this->teacher, User::factory()->create()->assignRole('asistan')] as $user) {
        $this->actingAs($user);
        $this->get('/yonetim/sertifika-sablonlari')->assertForbidden();
        $this->post('/yonetim/sertifika-sablonlari', certTplPayload())->assertForbidden();
        $this->put('/yonetim/sertifika-sablonlari/'.$this->default->id, certTplPayload())->assertForbidden();
        $this->delete('/yonetim/sertifika-sablonlari/'.$this->default->id)->assertForbidden();
        $this->get('/yonetim/sertifika-sablonlari/'.$this->default->id.'/onizle')->assertForbidden();
    }
    $this->actingAs($this->student)->get('/yonetim/sertifika-sablonlari')->assertForbidden();
    expect(CertificateTemplate::count())->toBe(1);
});

it('her zaman tek varsayılan şablon vardır; tablo boşken ilk şablon varsayılan olur', function () {
    $this->actingAs($this->admin);
    $other = CertificateTemplate::create(array_merge(CertificateTemplate::defaults(), ['name' => 'İkinci']));

    $this->post('/yonetim/sertifika-sablonlari/'.$other->id.'/varsayilan')->assertRedirect();
    expect(CertificateTemplate::where('is_default', true)->pluck('id')->all())->toBe([$other->id]);

    CertificateTemplate::query()->delete();
    $this->post('/yonetim/sertifika-sablonlari', certTplPayload())->assertRedirect();
    expect(CertificateTemplate::sole()->is_default)->toBeTrue();
});

it('kopyalama varsayılan olmayan bağımsız bir kopya üretir', function () {
    $this->actingAs($this->admin);
    Storage::disk('public_uploads')->put('certificates/bg.png', 'x');
    $this->default->update(['background_path' => 'certificates/bg.png']);

    $this->post('/yonetim/sertifika-sablonlari/'.$this->default->id.'/kopyala')->assertRedirect();
    $copy = CertificateTemplate::latest('id')->first();
    expect($copy->id)->not->toBe($this->default->id)
        ->and($copy->is_default)->toBeFalse()
        ->and($copy->name)->toBe('Standart sertifika (kopya)')
        ->and($copy->background_path)->not->toBe('certificates/bg.png');
    Storage::disk('public_uploads')->assertExists($copy->background_path);
});

it('varsayılan veya kullanılan şablon silinmez; kullanılmayan silinir ve görselleri gider', function () {
    $this->actingAs($this->admin);
    $this->delete('/yonetim/sertifika-sablonlari/'.$this->default->id)->assertSessionHasErrors('template');

    $used = CertificateTemplate::create(array_merge(CertificateTemplate::defaults(), ['name' => 'Kullanılan']));
    $this->course->update(['certificate_template_id' => $used->id]);
    $this->delete('/yonetim/sertifika-sablonlari/'.$used->id)->assertSessionHasErrors('template');

    Storage::disk('public_uploads')->put('certificates/sig.png', 'x');
    $free = CertificateTemplate::create(array_merge(CertificateTemplate::defaults(), ['name' => 'Boşta', 'signer1_signature_path' => 'certificates/sig.png']));
    $this->delete('/yonetim/sertifika-sablonlari/'.$free->id)->assertRedirect('/yonetim/sertifika-sablonlari');
    expect(CertificateTemplate::find($free->id))->toBeNull()->and(CertificateTemplate::count())->toBe(2);
    Storage::disk('public_uploads')->assertMissing('certificates/sig.png');
});

it('kurs ve etkinlik formunda şablon seçilir; boş = varsayılan; olmayan şablon reddedilir', function () {
    $this->actingAs($this->admin);
    $tpl = CertificateTemplate::create(array_merge(CertificateTemplate::defaults(), ['name' => 'Kurs şablonu']));
    $base = ['title' => 'Şablonlu Kurs', 'price' => '100', 'status' => 'draft'];

    $this->get('/yonetim/kurslar/'.$this->course->id.'?adim=sertifika')->assertOk()->assertSee('Sertifika şablonu')->assertSee('Kurs şablonu'); // Kurs Oluşturucu 4. adım
    $this->put('/yonetim/kurslar/'.$this->course->id, $base + ['certificate_template_id' => $tpl->id])->assertSessionHasNoErrors();
    expect($this->course->fresh()->certificate_template_id)->toBe($tpl->id);

    // Alan gönderilmezse (ör. modül kapalıyken) seçim korunur; boş gönderilirse varsayılana döner
    $this->put('/yonetim/kurslar/'.$this->course->id, $base)->assertSessionHasNoErrors();
    expect($this->course->fresh()->certificate_template_id)->toBe($tpl->id);
    $this->put('/yonetim/kurslar/'.$this->course->id, $base + ['certificate_template_id' => ''])->assertSessionHasNoErrors();
    expect($this->course->fresh()->certificate_template_id)->toBeNull();

    $this->put('/yonetim/kurslar/'.$this->course->id, $base + ['certificate_template_id' => 999999])->assertSessionHasErrors('certificate_template_id');

    $event = Course::factory()->inPerson()->create();
    $this->get('/yonetim/etkinlikler/'.$event->id.'?adim=sertifika')->assertOk()->assertSee('Sertifika şablonu');
    $this->put('/yonetim/etkinlikler/'.$event->id, ['title' => 'Etkinlik', 'price' => '0', 'status' => 'draft', 'certificate_template_id' => $tpl->id])->assertSessionHasNoErrors();
    expect($event->fresh()->certificate_template_id)->toBe($tpl->id);
});

it('PDF kursun şablonunu kullanır, seçilmemişse varsayılanı; yer tutucular doldurulur ve kaçışlanır', function () {
    $pdf = app(CertificatePdf::class);
    $tpl = CertificateTemplate::create(certTplPayload(['show_qr' => false, 'intro_text' => 'Sayın {ad_soyad} <b>x</b>']) + ['layout' => 'modern', 'orientation' => 'portrait']);

    expect($pdf->templateFor($this->course)->id)->toBe($this->default->id);
    $this->course->update(['certificate_template_id' => $tpl->id]);
    expect($pdf->templateFor($this->course->fresh())->id)->toBe($tpl->id);

    $cert = app(IssueCertificate::class)->handle($this->student, $this->course->fresh(), force: true);
    $html = $pdf->html($pdf->templateForCertificate($cert), $pdf->data($cert->load('user', 'course.instructor')));
    expect($html)->toContain('Katılım Belgesi')
        ->toContain('Sayın Ayşe Çağlar &lt;b&gt;x&lt;/b&gt;')
        ->toContain('2 saat 30 dakika')
        ->toContain('Eğitmen: Deniz Hoca')
        ->toContain('Ali Veli')
        ->not->toContain('Doğrulamak için okutun');

    // Silinmiş/olmayan şablon → varsayılan; hiç şablon yoksa kaydedilmemiş yedek
    expect(CertificatePdf::fill('{numara} {yok}', ['numara' => 'MP-1']))->toBe('MP-1 {yok}')
        ->and(CertificatePdf::upper('sertifika ışık'))->toBe('SERTİFİKA IŞIK');
    CertificateTemplate::query()->update(['is_default' => false]);
    expect($pdf->templateFor(null)->exists)->toBeTrue();
});

it('her yerleşim ve yönde geçerli PDF üretir', function () {
    $pdf = app(CertificatePdf::class);
    $sig = UploadedFile::fake()->image('s.png', 200, 60);
    Storage::disk('public_uploads')->put('certificates/s.png', $sig->get());
    foreach (CertificateLayout::cases() as $layout) {
        foreach (CertificateOrientation::cases() as $orientation) {
            $tpl = new CertificateTemplate(certTplPayload(['signer2_name' => 'İkinci İmza', 'signer2_signature_path' => 'certificates/s.png']) + ['layout' => $layout, 'orientation' => $orientation, 'show_qr' => true]);
            $tpl->layout = $layout;
            $tpl->orientation = $orientation;
            expect($pdf->render($tpl, $pdf->sampleData($this->course)))->toStartWith('%PDF');
        }
    }
});

it('sertifika şablonu anlık görüntü olarak saklanır; yeniden oluşturma güncel şablonu uygular', function () {
    $first = CertificateTemplate::create(array_merge(CertificateTemplate::defaults(), ['name' => 'İlk', 'title' => 'İlk Başlık']));
    $this->course->update(['certificate_template_id' => $first->id]);
    $cert = app(IssueCertificate::class)->handle($this->student, $this->course->fresh(), force: true);
    expect($cert->certificate_template_id)->toBe($first->id);

    $pdf = app(CertificatePdf::class);
    $path = $pdf->path($cert);
    Storage::disk('local')->assertExists($path);
    expect(Storage::disk('local')->get($path))->toStartWith('%PDF');

    // Kursun şablonu değişir: saklı PDF ve anlık görüntü aynı kalır, dosya silinse bile aynı şablonla üretilir
    $second = CertificateTemplate::create(array_merge(CertificateTemplate::defaults(), ['name' => 'İkinci', 'title' => 'İkinci Başlık']));
    $this->course->update(['certificate_template_id' => $second->id]);
    Storage::disk('local')->delete($path);
    $pdf->path($cert->fresh());
    expect($cert->fresh()->certificate_template_id)->toBe($first->id);

    // Yönetici "Yeniden oluştur": dosya yeniden üretilir, güncel şablon yazılır
    Storage::disk('local')->put($path, 'eski');
    $this->actingAs($this->admin)->post('/yonetim/sertifikalar/'.$cert->id.'/yeniden-olustur')->assertRedirect()->assertSessionHas('status');
    $cert->refresh();
    expect($cert->certificate_template_id)->toBe($second->id)
        ->and(Storage::disk('local')->get($cert->pdf_path))->toStartWith('%PDF');

    $this->get('/yonetim/sertifikalar')->assertOk()->assertSee('Yeniden oluştur')->assertSee('İkinci');
    $this->actingAs($this->teacher)->post('/yonetim/sertifikalar/'.$cert->id.'/yeniden-olustur')->assertForbidden();
});

it('eski sertifika (şablonsuz) varsayılan şablonla üretilir ve şablon kaydedilir', function () {
    $cert = app(IssueCertificate::class)->handle($this->student, $this->course, force: true);
    $cert->update(['certificate_template_id' => null]);

    $this->actingAs($this->student)->get('/panel/sertifikalarim/'.$cert->id.'/indir')->assertOk();
    expect($cert->fresh()->certificate_template_id)->toBe($this->default->id)
        ->and(Storage::disk('local')->get($cert->fresh()->pdf_path))->toStartWith('%PDF');
});

it('önizleme: kayıtlı şablon ve kaydedilmemiş form PDF olarak açılır, hiçbir şey kaydedilmez', function () {
    $this->actingAs($this->admin);
    $this->get('/yonetim/sertifika-sablonlari/'.$this->default->id.'/onizle?kurs='.$this->course->id)
        ->assertOk()->assertHeader('Content-Type', 'application/pdf');

    $response = $this->post('/yonetim/sertifika-sablonlari/onizle', certTplPayload([
        'preview_course_id' => $this->course->id,
        'background' => UploadedFile::fake()->image('bg.png', 800, 560),
    ]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($response->getContent())->toStartWith('%PDF')->and(CertificateTemplate::count())->toBe(1);

    // Düzenleme formundan (PUT) önizleme
    $this->put('/yonetim/sertifika-sablonlari/onizle?sablon='.$this->default->id, certTplPayload(['title' => 'Taslak']))->assertOk();
    expect($this->default->fresh()->title)->toBe('Başarı Sertifikası');

    $this->actingAs($this->teacher)->post('/yonetim/sertifika-sablonlari/onizle', certTplPayload())->assertForbidden();
});

it('sertifika modülü kapalıyken şablon sayfaları ve yeniden oluşturma 404, kurs formunda seçim yok', function () {
    config(['morfik.features.certificates' => false]);
    $this->actingAs($this->admin);
    $this->get('/yonetim/sertifika-sablonlari')->assertNotFound();
    $this->get('/yonetim/sertifika-sablonlari/'.$this->default->id)->assertNotFound();
    $this->post('/yonetim/sertifika-sablonlari/onizle', certTplPayload())->assertNotFound();
    $this->post('/yonetim/sertifikalar/1/yeniden-olustur')->assertNotFound();
    $this->get('/yonetim/kurslar/'.$this->course->id.'?adim=sertifika')->assertOk()->assertDontSee('Sertifika şablonu'); // adım yok, 1. adım açılır
});
