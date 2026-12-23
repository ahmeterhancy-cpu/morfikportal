<?php

use App\Enums\ReviewStatus;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonNote;
use App\Models\LessonProgress;
use App\Models\Question;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->travelTo(Carbon::parse('2027-01-10 10:00:00'));

    $this->admin = User::where('email', 'yonetici@demo.test')->first();
    $this->teacher = User::where('email', 'egitmen@demo.test')->first();
    $this->student = User::where('email', 'ogrenci@demo.test')->first();
    $this->otherTeacher = User::factory()->create()->assignRole('egitmen');

    $this->course = Course::factory()->create(['instructor_id' => $this->teacher->id, 'certificate_enabled' => true]);
    $this->a = $this->course->sections()->create(['title' => 'Bölüm A', 'sort_order' => 1]);
    $this->b = $this->course->sections()->create(['title' => 'Bölüm B', 'sort_order' => 2]);
    $mk = fn ($section, int $order, array $over = []) => Lesson::factory()->create($over + ['course_id' => $this->course->id, 'section_id' => $section->id, 'sort_order' => $order, 'duration_seconds' => 600]);
    $this->a1 = $mk($this->a, 1, ['title' => 'Ders A1']);
    $this->a2 = $mk($this->a, 2, ['title' => 'Ders A2']);
    $this->b1 = $mk($this->b, 3, ['title' => 'Ders B1']);

    $this->enrollment = Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'source' => 'purchase', 'status' => 'active', 'starts_at' => now()]);
    $this->watch = '/panel/egitimlerim/'.$this->course->slug.'/izle';
});

function curriculumOrder(array $sections): array
{
    return ['sections' => collect($sections)->map(fn ($lessons, $id) => ['id' => $id, 'lessons' => $lessons])->values()->all()];
}

it('sıralama: eğitmen kendi kursunu yeniden sıralar, dersi bölümler arası taşır; başkası 403', function () {
    $url = "/yonetim/kurslar/{$this->course->id}/mufredat/siralama";
    $order = curriculumOrder([$this->b->id => [$this->a2->id, $this->b1->id], $this->a->id => [$this->a1->id]]);

    $this->actingAs($this->otherTeacher)->postJson($url, $order)->assertForbidden();
    $this->actingAs($this->student)->postJson($url, $order)->assertForbidden();

    $this->actingAs($this->teacher)->postJson($url, $order)->assertOk()->assertJson(['ok' => true]);
    expect($this->course->sections()->orderBy('sort_order')->pluck('id')->all())->toBe([$this->b->id, $this->a->id])
        ->and($this->a2->fresh()->section_id)->toBe($this->b->id)
        ->and($this->b->lessons()->pluck('id')->all())->toBe([$this->a2->id, $this->b1->id])
        ->and($this->a->lessons()->pluck('id')->all())->toBe([$this->a1->id]);

    // Başka kursun dersi/bölümü sokulamaz
    $foreign = Lesson::factory()->create();
    $this->postJson($url, curriculumOrder([$this->a->id => [$this->a1->id, $foreign->id]]))->assertNotFound();
    expect($foreign->fresh()->section_id)->toBeNull();
    $this->postJson($url, ['sections' => 'x'])->assertUnprocessable();

    // Yönetici her kursu sıralar
    $this->actingAs($this->admin)->postJson($url, curriculumOrder([$this->a->id => [$this->a1->id, $this->a2->id], $this->b->id => [$this->b1->id]]))->assertOk();
    expect($this->a2->fresh()->section_id)->toBe($this->a->id);
});

it('ders formu: bölüm seçimiyle taşıma, dk:sn süre, kademeli açılış alanları; hızlı düzenleme', function () {
    $this->actingAs($this->teacher);
    $base = ['title' => 'Ders A1', 'type' => 'video', 'video_provider' => 'youtube', 'video_ref' => 'dQw4w9WgXcQ'];

    $this->put("/yonetim/kurslar/{$this->course->id}/dersler/{$this->a1->id}", $base + ['section_id' => $this->b->id, 'duration' => '1:02:05', 'drip_days' => 7, 'available_at' => '2027-02-01T09:00'])->assertSessionHasNoErrors();
    $l = $this->a1->fresh();
    expect($l->section_id)->toBe($this->b->id)->and($l->duration_seconds)->toBe(3725)->and($l->drip_days)->toBe(7)
        ->and($l->available_at->format('Y-m-d H:i'))->toBe('2027-02-01 09:00')
        ->and($l->sort_order)->toBeGreaterThan($this->b1->sort_order)
        ->and($l->video_provider)->toBe(\App\Enums\VideoProviderType::Youtube);

    $this->put("/yonetim/kurslar/{$this->course->id}/dersler/{$this->a1->id}", $base + ['duration' => '12:30'])->assertSessionHasNoErrors();
    expect($this->a1->fresh()->duration_seconds)->toBe(750)->and($this->a1->fresh()->section_id)->toBe($this->b->id);
    $this->put("/yonetim/kurslar/{$this->course->id}/dersler/{$this->a1->id}", $base + ['duration' => '12:99'])->assertSessionHasErrors('duration');

    // Başka kursun bölümüne taşınamaz
    $alien = Course::factory()->create()->sections()->create(['title' => 'Yabancı']);
    $this->put("/yonetim/kurslar/{$this->course->id}/dersler/{$this->a1->id}", $base + ['section_id' => $alien->id])->assertSessionHasErrors('section_id');

    // Canlı ders + ödev türleri
    $this->post("/yonetim/kurslar/{$this->course->id}/bolumler/{$this->a->id}/dersler", ['title' => 'Canlı', 'type' => 'live', 'live_starts_at' => '2027-01-20T20:00', 'live_url' => 'https://zoom.example/j/1'])->assertSessionHasNoErrors();
    expect(Lesson::where('title', 'Canlı')->first()->type)->toBe(\App\Enums\LessonType::Live);

    // Hızlı düzenleme (JSON): yalnız gönderilen alanlar değişir
    $this->patchJson("/yonetim/kurslar/{$this->course->id}/dersler/{$this->a2->id}/hizli", ['title' => 'Yeni ad', 'duration' => '5:00', 'is_preview' => true])
        ->assertOk()->assertJson(['title' => 'Yeni ad', 'duration' => '5:00', 'is_preview' => true]);
    expect($this->a2->fresh()->video_ref)->toBe('dQw4w9WgXcQ')->and($this->a2->fresh()->section_id)->toBe($this->a->id);
    $this->actingAs($this->otherTeacher)->patchJson("/yonetim/kurslar/{$this->course->id}/dersler/{$this->a2->id}/hizli", ['title' => 'X'])->assertForbidden();

    $this->actingAs($this->teacher)->get("/yonetim/kurslar/{$this->course->id}/mufredat")->assertOk()->assertSee('Yeni ad')->assertSee('Canlı ders');
});

it('kademeli açılış: drip dersi kilitli, tarihte açılır; önizleme hep açık', function () {
    $this->b1->update(['drip_days' => 3]);
    $this->a2->update(['available_at' => now()->addDays(5)]);
    $this->actingAs($this->student);

    $this->get($this->watch)->assertOk()->assertSee('13.01.2027 tarihinde açılır')->assertSee('15.01.2027 tarihinde açılır');
    $this->get($this->watch.'?ders='.$this->b1->id)->assertForbidden()->assertSee('Bu ders henüz açılmadı');
    $this->postJson('/panel/dersler/'.$this->b1->id.'/tamamla')->assertForbidden();
    $this->postJson('/panel/dersler/'.$this->b1->id.'/konum', ['seconds' => 10])->assertForbidden();

    $this->b1->update(['is_preview' => true]);
    $this->get($this->watch.'?ders='.$this->b1->id)->assertOk();
    $this->b1->update(['is_preview' => false]);

    $this->travelTo(now()->addDays(3));
    $this->get($this->watch.'?ders='.$this->b1->id)->assertOk();
    $this->get($this->watch.'?ders='.$this->a2->id)->assertForbidden();

    $this->travelTo(now()->addDays(2));
    $this->get($this->watch.'?ders='.$this->a2->id)->assertOk();
});

it('önceki/sonraki kilitli dersleri atlar', function () {
    $this->a2->update(['drip_days' => 10]);
    $this->actingAs($this->student);

    $page = $this->get($this->watch.'?ders='.$this->a1->id)->assertOk();
    expect($page->viewData('next')->id)->toBe($this->b1->id)->and($page->viewData('prev'))->toBeNull();

    $page = $this->get($this->watch.'?ders='.$this->b1->id);
    expect($page->viewData('prev')->id)->toBe($this->a1->id)->and($page->viewData('next'))->toBeNull();
});

it('öğrenci ders ekini indirir; kayıtsız ve kilitli derste reddedilir', function () {
    Storage::fake('local');
    $path = UploadedFile::fake()->create('notlar.pdf', 20, 'application/pdf')->store('lessons/'.$this->a1->id, 'local');
    $file = $this->a1->attachments()->create(['title' => 'Ders notları', 'path' => $path, 'size' => 20]);
    $url = "/panel/dersler/{$this->a1->id}/ekler/{$file->id}";

    $this->actingAs($this->student)->get($url)->assertOk()->assertDownload();
    $this->get($this->watch.'?ders='.$this->a1->id)->assertSee(route('panel.lesson.attachment', [$this->a1->id, $file]), false);
    $this->get("/panel/dersler/{$this->a2->id}/ekler/{$file->id}")->assertNotFound();

    $this->actingAs(User::factory()->create()->assignRole('ogrenci'))->get($url)->assertForbidden();

    $this->a1->update(['drip_days' => 2]);
    $this->actingAs($this->student)->get($url)->assertForbidden();
});

it('konum kaydı: %90 izlenince otomatik tamamlanır; geri alınabilir; kaldığın yerden devam', function () {
    $this->actingAs($this->student);
    $pos = '/panel/dersler/'.$this->a1->id.'/konum';

    $this->postJson($pos, ['seconds' => 120])->assertOk()->assertJson(['completed' => false]);
    expect(LessonProgress::where('lesson_id', $this->a1->id)->first())->position_seconds->toBe(120)->completed_at->toBeNull();

    // gömme adresi kayıtlı konumdan başlar
    $this->get($this->watch.'?ders='.$this->a1->id)->assertSee('start=120', false);
    $this->get($this->watch.'?ders='.$this->a1->id.'&t=42')->assertSee('start=42', false);

    $this->postJson($pos, ['seconds' => 540])->assertOk()->assertJson(['completed' => true, 'done' => 1]); // 540/600 = %90
    expect(LessonProgress::where('lesson_id', $this->a1->id)->first()->completed_at)->not->toBeNull();

    // süresi kayıtlı olmayan derste oynatıcının bildirdiği süre kullanılır
    $this->a2->update(['duration_seconds' => 0]);
    $this->postJson('/panel/dersler/'.$this->a2->id.'/konum', ['seconds' => 50, 'duration' => 100])->assertJson(['completed' => false]);
    $this->postJson('/panel/dersler/'.$this->a2->id.'/konum', ['seconds' => 95, 'duration' => 100])->assertJson(['completed' => true]);

    // geri al
    $this->deleteJson('/panel/dersler/'.$this->a1->id.'/tamamla')->assertOk()->assertJson(['done' => 1]);
    expect(LessonProgress::where('lesson_id', $this->a1->id)->first()->completed_at)->toBeNull();

    // Eğitimlerim: son görüntülenen derse devam bağlantısı
    $this->get($this->watch.'?ders='.$this->b1->id)->assertOk();
    $this->get('/panel/egitimlerim')->assertOk()->assertSee('Kaldığın yerden devam')->assertSee('?ders='.$this->b1->id, false);
});

it('notlar: ekle, düzenle, sil; başkasının notu 404; erişimsiz derse not yazılamaz', function () {
    $this->actingAs($this->student);

    $this->post('/panel/dersler/'.$this->a1->id.'/notlar', ['body' => 'Önemli an', 'position_seconds' => 75])->assertRedirect();
    $note = LessonNote::first();
    expect($note->user_id)->toBe($this->student->id)->and($note->position_seconds)->toBe(75);
    $this->get($this->watch.'?ders='.$this->a1->id)->assertSee('Önemli an')->assertSee('1:15');

    $this->put('/panel/notlar/'.$note->id, ['body' => 'Güncel'])->assertRedirect();
    expect($note->fresh()->body)->toBe('Güncel');
    $this->post('/panel/dersler/'.$this->a1->id.'/notlar', ['body' => ''])->assertSessionHasErrors('body');

    $intruder = User::factory()->create()->assignRole('ogrenci');
    $this->actingAs($intruder)->put('/panel/notlar/'.$note->id, ['body' => 'ele geçirildi'])->assertNotFound();
    $this->delete('/panel/notlar/'.$note->id)->assertNotFound();
    $this->post('/panel/dersler/'.$this->a1->id.'/notlar', ['body' => 'x'])->assertForbidden();
    expect($note->fresh()->body)->toBe('Güncel');

    $this->actingAs($this->student)->delete('/panel/notlar/'.$note->id)->assertRedirect();
    expect(LessonNote::count())->toBe(0);
});

it('ders sayfası onaylı soruları ve yanıtları, öğrencinin kendi bekleyen sorusunu gösterir', function () {
    $other = User::factory()->create();
    $approved = Question::create(['user_id' => $other->id, 'course_id' => $this->course->id, 'lesson_id' => $this->a1->id, 'body' => 'Onaylı soru metni', 'status' => ReviewStatus::Approved]);
    $approved->answers()->create(['user_id' => $this->teacher->id, 'body' => 'Eğitmen yanıtı']);
    Question::create(['user_id' => $other->id, 'course_id' => $this->course->id, 'lesson_id' => $this->a1->id, 'body' => 'Başkasının bekleyen sorusu', 'status' => ReviewStatus::Pending]);
    Question::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'lesson_id' => $this->a1->id, 'body' => 'Benim bekleyen sorum', 'status' => ReviewStatus::Pending]);

    $this->actingAs($this->student)->get($this->watch.'?ders='.$this->a1->id)->assertOk()
        ->assertSee('Onaylı soru metni')->assertSee('Eğitmen yanıtı')->assertSee('Benim bekleyen sorum')->assertDontSee('Başkasının bekleyen sorusu');
});

it('tüm dersler tamamlanınca sertifika üretilir; kalan süre hesaplanır', function () {
    $this->actingAs($this->student);
    $this->get($this->watch)->assertSee('30 dk kaldı');

    foreach ([$this->a1, $this->a2, $this->b1] as $lesson) {
        $this->post('/panel/dersler/'.$lesson->id.'/tamamla')->assertRedirect();
    }

    expect($this->enrollment->fresh()->completed_at)->not->toBeNull()
        ->and(Certificate::where('user_id', $this->student->id)->where('course_id', $this->course->id)->exists())->toBeTrue();
    $this->get($this->watch)->assertOk()->assertDontSee('kaldı');
});
