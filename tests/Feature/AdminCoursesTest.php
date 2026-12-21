<?php

use App\Models\Category;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(ProductionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('yonetici');
    $this->teacher = User::factory()->create()->assignRole('egitmen');
    $this->assistant = User::factory()->create()->assignRole('asistan');
    $this->student = User::factory()->create()->assignRole('ogrenci');
});

function coursePayload(array $over = []): array
{
    return $over + ['title' => 'Yeni Çağrı Kursu', 'price' => '1.250,50', 'status' => 'draft', 'summary' => 'Özet'];
}

it('yönetim alanına öğrenci giremez, misafir girişe yönlenir', function () {
    $this->get('/yonetim')->assertRedirect('/giris');
    $this->actingAs($this->student)->get('/yonetim')->assertForbidden();
    $this->actingAs($this->student)->get('/yonetim/kurslar')->assertForbidden();
    $this->actingAs($this->assistant)->get('/yonetim')->assertOk();
});

it('yönetici kurs oluşturur: TL → kuruş, slug Türkçeden üretilir, açıklama temizlenir, yayınlayınca tarih yazılır', function () {
    $this->actingAs($this->admin);

    $this->post('/yonetim/kurslar', coursePayload(['description' => '<p onclick="x()">Merhaba</p><script>alert(1)</script><a href="javascript:alert(1)">tık</a>', 'status' => 'published']))->assertRedirect();

    $course = Course::first();
    expect($course->price)->toBe(125050)->and($course->slug)->toBe('yeni-cagri-kursu')->and($course->type->value)->toBe('online')
        ->and($course->published_at)->not->toBeNull()
        ->and($course->description)->not->toContain('script')->not->toContain('onclick')->not->toContain('javascript:')->toContain('Merhaba');
    $this->get('/egitimler/yeni-cagri-kursu')->assertOk();
});

it('aynı başlık benzersiz slug alır; elle girilen slug doğrulanır', function () {
    $this->actingAs($this->admin);
    $this->post('/yonetim/kurslar', coursePayload());
    $this->post('/yonetim/kurslar', coursePayload());

    expect(Course::orderBy('id')->pluck('slug')->all())->toBe(['yeni-cagri-kursu', 'yeni-cagri-kursu-2']);
    $this->post('/yonetim/kurslar', coursePayload(['slug' => 'Büyük Harf']))->assertSessionHasErrors('slug');
    $this->post('/yonetim/kurslar', coursePayload(['slug' => 'yeni-cagri-kursu']))->assertSessionHasErrors('slug');
});

it('doğrulama: başlık ve fiyat zorunlu, geçersiz durum reddedilir', function () {
    $this->actingAs($this->admin)->post('/yonetim/kurslar', ['status' => 'x'])->assertSessionHasErrors(['title', 'price', 'status']);
});

it('kapak görseli yüklenir ve büyük görsel küçültülür; sahte dosya reddedilir', function () {
    Storage::fake('public_uploads');
    $this->actingAs($this->admin);

    $this->post('/yonetim/kurslar', coursePayload(['cover' => UploadedFile::fake()->image('kapak.jpg', 3000, 1500)]));
    $path = Course::first()->cover_path;
    Storage::disk('public_uploads')->assertExists($path);
    expect(getimagesizefromstring(Storage::disk('public_uploads')->get($path))[0])->toBe(1600);

    $this->post('/yonetim/kurslar', coursePayload(['title' => 'Diğer', 'cover' => UploadedFile::fake()->create('virus.php', 10)]))->assertSessionHasErrors('cover');
});

it('eğitmen yalnız kendi kurslarını görür ve düzenler; kendisine atanmak zorundadır', function () {
    $mine = Course::factory()->create(['instructor_id' => $this->teacher->id, 'title' => 'Benim Kursum']);
    $theirs = Course::factory()->create(['title' => 'Başkasının Kursu']);
    $this->actingAs($this->teacher);

    $this->get('/yonetim/kurslar')->assertSee('Benim Kursum')->assertDontSee('Başkasının Kursu');
    $this->get('/yonetim/kurslar/'.$mine->id)->assertOk();
    $this->get('/yonetim/kurslar/'.$theirs->id)->assertForbidden();
    $this->put('/yonetim/kurslar/'.$theirs->id, coursePayload())->assertForbidden();

    $this->post('/yonetim/kurslar', coursePayload(['instructor_id' => $this->admin->id]));
    expect(Course::where('title', 'Yeni Çağrı Kursu')->first()->instructor_id)->toBe($this->teacher->id);

    $this->delete('/yonetim/kurslar/'.$mine->id)->assertForbidden(); // silmek yalnız yönetici
});

it('asistan kurs oluşturamaz veya düzenleyemez', function () {
    $course = Course::factory()->create();
    $this->actingAs($this->assistant)->post('/yonetim/kurslar', coursePayload())->assertForbidden();
    $this->put('/yonetim/kurslar/'.$course->id, coursePayload())->assertForbidden();
});

it('silme soft delete: kayıt kalır, sitede görünmez', function () {
    $course = Course::factory()->create();
    $this->actingAs($this->admin)->delete('/yonetim/kurslar/'.$course->id)->assertRedirect('/yonetim/kurslar');

    expect(Course::count())->toBe(0)->and(Course::withTrashed()->count())->toBe(1);
    $this->get('/egitimler/'.$course->slug)->assertNotFound();
});

it('listede arama ve durum süzgeci çalışır; etkinlikler ayrı listelenir', function () {
    Course::factory()->create(['title' => 'Aranan Kurs']);
    Course::factory()->draft()->create(['title' => 'Taslak Kurs']);
    Course::factory()->inPerson()->create(['title' => 'Atölye X']);
    $this->actingAs($this->admin);

    $this->get('/yonetim/kurslar?q=Aranan')->assertSee('Aranan Kurs')->assertDontSee('Taslak Kurs');
    $this->get('/yonetim/kurslar?durum=draft')->assertSee('Taslak Kurs')->assertDontSee('Aranan Kurs');
    $this->get('/yonetim/kurslar')->assertDontSee('Atölye X');
    $this->get('/yonetim/etkinlikler')->assertSee('Atölye X');
});

it('müfredat: bölüm ve ders ekle/güncelle/sil, sıralama taşıma', function () {
    $course = Course::factory()->create();
    $this->actingAs($this->admin);

    $this->post("/yonetim/kurslar/{$course->id}/bolumler", ['title' => 'Bölüm A']);
    $this->post("/yonetim/kurslar/{$course->id}/bolumler", ['title' => 'Bölüm B']);
    [$a, $b] = $course->sections()->orderBy('sort_order')->get()->all();
    expect([$a->sort_order, $b->sort_order])->toBe([1, 2]);

    $this->post("/yonetim/kurslar/{$course->id}/bolumler/{$b->id}/tasi", ['yon' => 'yukari']);
    expect($course->sections()->orderBy('sort_order')->pluck('title')->all())->toBe(['Bölüm B', 'Bölüm A']);

    $lessonData = ['title' => 'Ders 1', 'type' => 'video', 'video_provider' => 'youtube', 'video_ref' => 'dQw4w9WgXcQ', 'duration_minutes' => 12, 'is_preview' => '1', 'content' => '<p>x</p><script>y</script>'];
    $this->post("/yonetim/kurslar/{$course->id}/bolumler/{$a->id}/dersler", $lessonData)->assertSessionHasNoErrors();
    $this->post("/yonetim/kurslar/{$course->id}/bolumler/{$a->id}/dersler", ['title' => 'Ders 2'] + $lessonData);
    [$l1, $l2] = $a->lessons()->orderBy('sort_order')->get()->all();
    expect($l1->duration_seconds)->toBe(720)->and($l1->is_preview)->toBeTrue()->and($l1->content)->not->toContain('script');

    $this->post("/yonetim/kurslar/{$course->id}/dersler/{$l2->id}/tasi", ['yon' => 'yukari']);
    expect($a->lessons()->orderBy('sort_order')->pluck('title')->all())->toBe(['Ders 2', 'Ders 1']);

    $this->put("/yonetim/kurslar/{$course->id}/dersler/{$l1->id}", ['title' => 'Yeni Ad', 'type' => 'text'])->assertSessionHasNoErrors();
    expect($l1->fresh()->title)->toBe('Yeni Ad')->and($l1->fresh()->is_preview)->toBeFalse();
    $this->post("/yonetim/kurslar/{$course->id}/dersler", [])->assertNotFound();

    $this->delete("/yonetim/kurslar/{$course->id}/dersler/{$l1->id}");
    $this->delete("/yonetim/kurslar/{$course->id}/bolumler/{$a->id}");
    expect(Lesson::count())->toBe(0)->and($course->sections()->count())->toBe(1);
    $this->get("/yonetim/kurslar/{$course->id}/mufredat")->assertOk()->assertSee('Bölüm B');
});

it('başka kursun bölümü/dersi bu kurs üzerinden değiştirilemez', function () {
    $mine = Course::factory()->create();
    $other = Course::factory()->create();
    $section = $other->sections()->create(['title' => 'Yabancı']);
    $this->actingAs($this->admin);

    $this->put("/yonetim/kurslar/{$mine->id}/bolumler/{$section->id}", ['title' => 'Ele geçirildi'])->assertNotFound();
    expect($section->fresh()->title)->toBe('Yabancı');
});

it('ders eki private diske yüklenir; yalnız yetkili indirir', function () {
    Storage::fake('local');
    $course = Course::factory()->create();
    $lesson = Lesson::factory()->create(['course_id' => $course->id]);
    $this->actingAs($this->admin);

    $this->post("/yonetim/kurslar/{$course->id}/dersler/{$lesson->id}/ek", ['file' => UploadedFile::fake()->create('notlar.pdf', 100, 'application/pdf')])->assertSessionHasNoErrors();
    $this->post("/yonetim/kurslar/{$course->id}/dersler/{$lesson->id}/ek", ['file' => UploadedFile::fake()->create('x.exe', 10)])->assertSessionHasErrors('file');

    $attachment = $lesson->attachments()->first();
    Storage::disk('local')->assertExists($attachment->path);
    $this->get('/yonetim/ekler/'.$attachment->id)->assertOk();

    $this->actingAs($this->student)->get('/yonetim/ekler/'.$attachment->id)->assertForbidden();
});

it('sınav: oluştur, soru + seçenek ekle, doğru seçenek zorunlu, sil', function () {
    $course = Course::factory()->create();
    $this->actingAs($this->admin);

    $this->post("/yonetim/kurslar/{$course->id}/sinavlar", ['title' => 'Final', 'pass_score' => 80]);
    $quiz = Quiz::first();
    expect($quiz->pass_score)->toBe(80);

    $this->post("/yonetim/kurslar/{$course->id}/sinavlar/{$quiz->id}/sorular", ['body' => 'Soru?', 'options' => ['A', 'B', '', ''], 'correct' => 1])->assertSessionHasNoErrors();
    $question = $quiz->questions()->first();
    expect($question->options)->toHaveCount(2)->and($question->options->firstWhere('is_correct', true)->body)->toBe('B');

    $this->post("/yonetim/kurslar/{$course->id}/sinavlar/{$quiz->id}/sorular", ['body' => 'Soru 2?', 'options' => ['A', '', '', ''], 'correct' => 0])->assertSessionHasErrors('options');
    $this->post("/yonetim/kurslar/{$course->id}/sinavlar/{$quiz->id}/sorular", ['body' => 'Soru 3?', 'options' => ['A', 'B', '', ''], 'correct' => 3])->assertSessionHasErrors('options'); // boş seçenek doğru olamaz

    $this->get("/yonetim/kurslar/{$course->id}/sinavlar")->assertOk()->assertSee('Soru?');
    $this->delete("/yonetim/kurslar/{$course->id}/sinavlar/{$quiz->id}");
    expect(Quiz::count())->toBe(0)->and(App\Models\QuizOption::count())->toBe(0);
});

it('yönetim menüsü rolüne göre süzülür ve erişim ile tutarlıdır', function () {
    $this->actingAs($this->assistant)->get('/yonetim')->assertSee('Etkinlikler')->assertDontSee('/yonetim/kurslar', false)->assertDontSee('/yonetim/ayarlar', false);
    $this->actingAs($this->admin)->get('/yonetim')->assertSee('/yonetim/kurslar', false);
});
