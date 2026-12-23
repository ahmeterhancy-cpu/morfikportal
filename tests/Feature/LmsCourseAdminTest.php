<?php

use App\Actions\Checkout\CompleteOrder;
use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Quiz;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-24 10:00:00', 'Asia/Famagusta'));
    $this->seed(DatabaseSeeder::class);
    $this->admin = User::where('email', 'yonetici@demo.test')->first();
    $this->teacher = User::where('email', 'egitmen@demo.test')->first();
    $this->student = User::where('email', 'ogrenci@demo.test')->first();
});

function lmsPayload(array $over = []): array
{
    return $over + ['title' => 'LMS Kursu', 'price' => '1.000', 'status' => 'draft', 'summary' => 'Özet'];
}

it('liste durum sekmelerini sayılarla gösterir; çöp sekmesi silinenleri listeler', function () {
    $draft = Course::factory()->draft()->create(['title' => 'Sekme Taslak']);
    $archived = Course::factory()->create(['title' => 'Sekme Arşiv', 'status' => CourseStatus::Archived]);
    $trashed = Course::factory()->create(['title' => 'Sekme Çöp']);
    $trashed->delete();

    $online = Course::where('type', 'online');
    $all = (clone $online)->count();
    $published = (clone $online)->where('status', 'published')->count();
    $trash = Course::onlyTrashed()->where('type', 'online')->count();

    $this->actingAs($this->admin);
    $res = $this->get('/yonetim/kurslar')->assertOk()->assertSee('Sekme Taslak')->assertSee('Sekme Arşiv')->assertDontSee('Sekme Çöp');
    $html = preg_replace('/\s+/', ' ', $res->getContent());
    expect($html)->toMatch('/Tümü<span[^>]*>'.$all.'</')
        ->toMatch('/Yayında<span[^>]*>'.$published.'</')
        ->toMatch('/Çöp<span[^>]*>'.$trash.'</');

    $this->get('/yonetim/kurslar?durum=archived')->assertSee('Sekme Arşiv')->assertDontSee('Sekme Taslak');
    $this->get('/yonetim/kurslar?durum=cop')->assertSee('Sekme Çöp')->assertSee('Geri yükle')->assertSee('Kalıcı sil')->assertDontSee('Sekme Taslak');
    $this->get('/yonetim/kurslar?sirala=ogrenci')->assertOk();
    $this->get('/yonetim/kurslar?sirala=ad&q=Sekme')->assertSeeInOrder(['Sekme Arşiv', 'Sekme Taslak']);
    $this->get('/yonetim/etkinlikler?durum=cop')->assertOk()->assertDontSee('Sekme Çöp');
});

it('öğrenci sayısı: online aktif erişim, etkinlikte tüm oturumların geçerli biletleri', function () {
    $course = Course::factory()->create(['title' => 'Sayaç Kursu']);
    Enrollment::create(['user_id' => $this->student->id, 'course_id' => $course->id, 'source' => 'manual', 'status' => 'active']);
    Enrollment::create(['user_id' => $this->teacher->id, 'course_id' => $course->id, 'source' => 'manual', 'status' => 'revoked']);
    $this->actingAs($this->admin);

    $this->get('/yonetim/kurslar?q=Sayaç')->assertOk()->assertSee('Sayaç Kursu')->assertSee('1 öğrenci');

    $event = Course::factory()->inPerson()->create(['title' => 'Sayaç Etkinliği']);
    [$s1, $s2] = CourseSession::factory()->count(2)->create(['course_id' => $event->id])->all();
    \App\Models\Ticket::create(['user_id' => $this->student->id, 'course_session_id' => $s1->id, 'code' => 'SAYAC00001', 'status' => 'valid']);
    \App\Models\Ticket::create(['user_id' => $this->student->id, 'course_session_id' => $s2->id, 'code' => 'SAYAC00002', 'status' => 'used']);
    \App\Models\Ticket::create(['user_id' => $this->teacher->id, 'course_session_id' => $s2->id, 'code' => 'SAYAC00003', 'status' => 'cancelled']);
    $this->get('/yonetim/etkinlikler?q=Sayaç')->assertOk()->assertSee('Sayaç Etkinliği')->assertSee('2 öğrenci');
});

it('çöpe at, geri yükle; bağlı kaydı olan kurs kalıcı silinemez, olmayan silinir', function () {
    $free = Course::factory()->create(['title' => 'Boş Kurs']);
    $sold = Course::factory()->create(['title' => 'Satılmış Kurs']);
    Enrollment::create(['user_id' => $this->student->id, 'course_id' => $sold->id, 'source' => 'purchase', 'status' => 'active']);
    $this->actingAs($this->admin);

    $this->delete('/yonetim/kurslar/'.$free->id)->assertRedirect('/yonetim/kurslar');
    $this->delete('/yonetim/kurslar/'.$sold->id);
    expect(Course::onlyTrashed()->whereKey([$free->id, $sold->id])->count())->toBe(2);

    $this->post("/yonetim/kurslar/cop/{$free->id}/geri-yukle")->assertRedirect();
    expect($free->fresh()->trashed())->toBeFalse();

    $this->delete("/yonetim/kurslar/cop/{$sold->id}")->assertSessionHas('error');
    expect(Course::withTrashed()->find($sold->id))->not->toBeNull();

    $free->delete();
    $this->delete("/yonetim/kurslar/cop/{$free->id}")->assertSessionHas('status');
    expect(Course::withTrashed()->find($free->id))->toBeNull();

    // Çöpte olmayan kurs bu rotadan silinemez; etkinlik rotasından kurs silinemez
    $live = Course::factory()->create();
    $this->delete("/yonetim/kurslar/cop/{$live->id}")->assertNotFound();
    $live->delete();
    $this->delete("/yonetim/etkinlikler/cop/{$live->id}")->assertNotFound();

    // Eğitmen geri yükleyemez / kalıcı silemez
    $this->actingAs($this->teacher)->post("/yonetim/kurslar/cop/{$live->id}/geri-yukle")->assertForbidden();
});

it('etkinlikte bilet varsa kalıcı silme reddedilir', function () {
    $event = Course::factory()->inPerson()->create();
    $session = CourseSession::factory()->create(['course_id' => $event->id]);
    \App\Models\Ticket::create(['user_id' => $this->student->id, 'course_session_id' => $session->id, 'code' => 'TESTKOD123', 'status' => 'valid']);
    $event->delete();

    $this->actingAs($this->admin)->delete("/yonetim/etkinlikler/cop/{$event->id}")->assertSessionHas('error');
    expect(Course::withTrashed()->find($event->id))->not->toBeNull();
});

it('toplu yayınla, arşivle, çöpe at ve geri yükle', function () {
    $a = Course::factory()->draft()->create();
    $b = Course::factory()->draft()->create();
    $this->actingAs($this->admin);

    $this->post('/yonetim/kurslar/toplu-islem', ['action' => 'publish', 'ids' => [$a->id, $b->id]])->assertSessionHas('status');
    expect($a->fresh()->status)->toBe(CourseStatus::Published)->and($a->fresh()->published_at)->not->toBeNull()
        ->and($b->fresh()->status)->toBe(CourseStatus::Published);

    $this->post('/yonetim/kurslar/toplu-islem', ['action' => 'archive', 'ids' => [$a->id]]);
    expect($a->fresh()->status)->toBe(CourseStatus::Archived);

    $this->post('/yonetim/kurslar/toplu-islem', ['action' => 'trash', 'ids' => [$a->id, $b->id]]);
    expect(Course::whereKey([$a->id, $b->id])->count())->toBe(0);

    $this->post('/yonetim/kurslar/toplu-islem', ['action' => 'restore', 'ids' => [$a->id, $b->id]]);
    expect(Course::whereKey([$a->id, $b->id])->count())->toBe(2);

    $this->post('/yonetim/kurslar/toplu-islem', ['action' => 'x', 'ids' => [$a->id]])->assertSessionHasErrors('action');
    $this->post('/yonetim/kurslar/toplu-islem', ['action' => 'publish'])->assertSessionHasErrors('ids');

    // Etkinlik rotasından online kursa toplu işlem yapılamaz
    $this->post('/yonetim/etkinlikler/toplu-islem', ['action' => 'draft', 'ids' => [$a->id]])->assertForbidden();
    expect($a->fresh()->status)->toBe(CourseStatus::Archived);
});

it('eğitmen başkasının kursunu toplu düzenleyemez; kendi kursunu yayınlar ama çöpe atamaz', function () {
    $mine = Course::factory()->draft()->create(['instructor_id' => $this->teacher->id]);
    $theirs = Course::factory()->draft()->create(['instructor_id' => $this->admin->id]);
    $this->actingAs($this->teacher);

    $this->post('/yonetim/kurslar/toplu-islem', ['action' => 'publish', 'ids' => [$mine->id, $theirs->id]])->assertForbidden();
    expect($mine->fresh()->status)->toBe(CourseStatus::Draft)->and($theirs->fresh()->status)->toBe(CourseStatus::Draft);

    $this->post('/yonetim/kurslar/toplu-islem', ['action' => 'publish', 'ids' => [$mine->id]])->assertSessionHas('status');
    expect($mine->fresh()->status)->toBe(CourseStatus::Published);

    $this->post('/yonetim/kurslar/toplu-islem', ['action' => 'trash', 'ids' => [$mine->id]])->assertForbidden();
    expect($mine->fresh()->trashed())->toBeFalse();

    $this->post("/yonetim/kurslar/{$theirs->id}/kopyala")->assertForbidden();
});

it('kopyala: taslak kopya, benzersiz adres, bölüm/ders/sınav yapısı taşınır', function () {
    $course = Course::factory()->create(['title' => 'Kaynak Kurs', 'outcomes' => ['A'], 'faq' => [['q' => 'S?', 'a' => 'C.']], 'access_months' => 6]);
    $section = $course->sections()->create(['title' => 'Bölüm 1', 'sort_order' => 1]);
    $lesson = $course->lessons()->create(['section_id' => $section->id, 'title' => 'Ders 1', 'type' => 'text', 'sort_order' => 1]);
    $quiz = Quiz::create(['course_id' => $course->id, 'lesson_id' => $lesson->id, 'title' => 'Sınav 1', 'pass_score' => 60]);
    $question = $quiz->questions()->create(['body' => 'Soru?', 'sort_order' => 1]);
    $question->options()->create(['body' => 'Evet', 'is_correct' => true]);
    Enrollment::create(['user_id' => $this->student->id, 'course_id' => $course->id, 'source' => 'manual', 'status' => 'active']);

    $this->actingAs($this->admin);
    $this->post("/yonetim/kurslar/{$course->id}/kopyala")->assertRedirect();
    $this->post("/yonetim/kurslar/{$course->id}/kopyala");

    $copies = Course::where('title', 'Kaynak Kurs (kopya)')->orderBy('id')->get();
    expect($copies)->toHaveCount(2);
    $copy = $copies->first();
    expect($copy->status)->toBe(CourseStatus::Draft)->and($copy->published_at)->toBeNull()
        ->and($copy->slug)->toBe('kaynak-kurs-kopya')->and($copies->last()->slug)->toBe('kaynak-kurs-kopya-2')
        ->and($copy->price)->toBe($course->price)->and($copy->outcomes)->toBe(['A'])->and($copy->access_months)->toBe(6)
        ->and($copy->enrollments()->count())->toBe(0);

    $newSection = $copy->sections()->first();
    $newLesson = $copy->lessons()->first();
    expect($newSection->title)->toBe('Bölüm 1')->and($newLesson->section_id)->toBe($newSection->id)
        ->and($newLesson->title)->toBe('Ders 1');
    $newQuiz = $copy->quizzes()->with('questions.options')->first();
    expect($newQuiz->lesson_id)->toBe($newLesson->id)->and($newQuiz->questions)->toHaveCount(1)
        ->and($newQuiz->questions->first()->options->first()->is_correct)->toBeTrue();
    expect($section->fresh()->course_id)->toBe($course->id); // kaynak değişmedi
});

it('ileri tarihli yayın: tarih gelene kadar sitede görünmez', function () {
    $this->actingAs($this->admin)->post('/yonetim/kurslar', lmsPayload(['title' => 'Planlı Kurs', 'status' => 'published', 'published_at' => '2026-12-30T09:00']))->assertRedirect();
    $course = Course::where('title', 'Planlı Kurs')->first();
    expect($course->published_at->format('Y-m-d H:i'))->toBe('2026-12-30 09:00')->and($course->isScheduled())->toBeTrue();

    auth()->logout();
    $this->get('/egitimler/planli-kurs')->assertNotFound();
    $this->get('/egitimler')->assertDontSee('Planlı Kurs');

    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-30 09:01:00', 'Asia/Famagusta'));
    $this->get('/egitimler/planli-kurs')->assertOk();
});

it('erişim süresi: satın alımda bitiş tarihi yazılır; ömür boyu kursta boş kalır', function () {
    $limited = Course::factory()->create(['access_months' => 3, 'price' => 1000_00]);
    $lifetime = Course::factory()->create(['access_months' => null, 'price' => 1000_00]);
    $order = Order::factory()->create(['user_id' => $this->student->id, 'subtotal' => 2000_00, 'total' => 2000_00]);
    foreach ([$limited, $lifetime] as $c) {
        $order->items()->create(['purchasable_type' => 'course', 'purchasable_id' => $c->id, 'title' => $c->title, 'unit_price' => 1000_00, 'quantity' => 1, 'total' => 1000_00]);
    }

    expect(app(CompleteOrder::class)->handle($order, 'fake', 'T-ACCESS-1', 2000_00))->toBe('completed');

    $e = Enrollment::where('user_id', $this->student->id)->where('course_id', $limited->id)->first();
    expect($e->ends_at->format('Y-m-d'))->toBe('2027-03-24')
        ->and(Enrollment::where('user_id', $this->student->id)->where('course_id', $lifetime->id)->first()->ends_at)->toBeNull();

    // CourseAccess süresi dolan erişimi kapatır
    $access = app(\App\Services\Learning\CourseAccess::class);
    expect($access->canAccess($this->student, $limited))->toBeTrue();
    $this->travelTo(\Illuminate\Support\Carbon::parse('2027-03-25 10:00:00', 'Asia/Famagusta'));
    expect($access->canAccess($this->student, $limited))->toBeFalse();

    // Yeniden satın alma erişimi yeniler
    $again = Order::factory()->create(['user_id' => $this->student->id, 'subtotal' => 1000_00, 'total' => 1000_00]);
    $again->items()->create(['purchasable_type' => 'course', 'purchasable_id' => $limited->id, 'title' => $limited->title, 'unit_price' => 1000_00, 'quantity' => 1, 'total' => 1000_00]);
    app(CompleteOrder::class)->handle($again, 'fake', 'T-ACCESS-2', 1000_00);
    expect($e->fresh()->ends_at->format('Y-m-d'))->toBe('2027-06-25')->and($access->canAccess($this->student, $limited))->toBeTrue();
});

it('form: tanıtım videosu, kazanımlar, gereksinimler, SSS, erişim ve ön koşul kaydedilir; sitede görünür', function () {
    $pre = Course::factory()->create(['title' => 'Ön Kurs']);
    $this->actingAs($this->admin);

    $this->post('/yonetim/kurslar', lmsPayload([
        'title' => 'Zengin Kurs', 'status' => 'published',
        'intro_video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        'outcomes' => ['Birinci kazanım', '', '  İkinci kazanım '],
        'requirements' => ['Bilgisayar'],
        'faq' => [['q' => 'Ne zaman?', 'a' => 'Hemen.'], ['q' => '', 'a' => '']],
        'access_months' => '12',
        'prerequisite_course_id' => $pre->id,
    ]))->assertSessionHasNoErrors()->assertRedirect();

    $course = Course::where('title', 'Zengin Kurs')->first();
    expect($course->outcomes)->toBe(['Birinci kazanım', 'İkinci kazanım'])
        ->and($course->requirements)->toBe(['Bilgisayar'])
        ->and($course->faq)->toBe([['q' => 'Ne zaman?', 'a' => 'Hemen.']])
        ->and($course->access_months)->toBe(12)
        ->and($course->prerequisite_course_id)->toBe($pre->id);

    $this->get('/yonetim/kurslar/'.$course->id)->assertOk()->assertSee('Birinci kazanım')->assertSee('Ne zaman?');

    $this->get('/egitimler/'.$course->slug)->assertOk()
        ->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
        ->assertSee('Neler öğreneceksiniz')->assertSee('İkinci kazanım')
        ->assertSee('Bilgisayar')->assertSee('Ne zaman?')->assertSee('12 ay erişim')->assertSee('Ön Kurs');

    // Doğrulama: geçersiz video, liste sınırı, eksik SSS cevabı, izinsiz erişim süresi, kendisi ön koşul olamaz
    $this->put('/yonetim/kurslar/'.$course->id, lmsPayload([
        'intro_video_url' => 'https://example.com/video.mp4',
        'outcomes' => array_fill(0, 21, 'x'),
        'faq' => [['q' => 'Soru', 'a' => '']],
        'access_months' => '5',
        'prerequisite_course_id' => $course->id,
    ]))->assertSessionHasErrors(['intro_video_url', 'outcomes', 'faq.0.a', 'access_months', 'prerequisite_course_id']);

    // Listeler boşaltılabilir; ömür boyu erişime dönülür
    $this->put('/yonetim/kurslar/'.$course->id, lmsPayload(['title' => 'Zengin Kurs', 'status' => 'published']))->assertSessionHasNoErrors();
    expect($course->fresh()->outcomes)->toBeNull()->and($course->fresh()->faq)->toBeNull()->and($course->fresh()->access_months)->toBeNull();
    $this->get('/egitimler/'.$course->slug)->assertSee('Ömür boyu erişim')->assertDontSee('Neler öğreneceksiniz');
});

it('tanıtım videosu bağlantıları gizlilik dostu gömme adresine çevrilir', function () {
    expect(\App\Support\IntroVideo::embedUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10'))->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0')
        ->and(\App\Support\IntroVideo::embedUrl('https://vimeo.com/123456789'))->toBe('https://player.vimeo.com/video/123456789?dnt=1')
        ->and(\App\Support\IntroVideo::embedUrl('https://iframe.mediadelivery.net/play/12345/0e3a3f2c-1b2d-4c5e-8f9a-123456789abc'))->toStartWith('https://iframe.mediadelivery.net/embed/12345/')
        ->and(\App\Support\IntroVideo::embedUrl('https://evil.test/youtube.com/watch?v=dQw4w9WgXcQ'))->toBeNull();
});

it('liste mobil kart ve masaüstü tabloyu birlikte üretir; asistan toplu işlem görmez', function () {
    $this->actingAs($this->admin)->get('/yonetim/kurslar')->assertOk()->assertSee('Toplu işlem…')->assertSee('md:hidden', false);
    $assistant = User::where('email', 'asistan@demo.test')->first();
    $this->actingAs($assistant)->get('/yonetim/kurslar')->assertOk()->assertDontSee('Toplu işlem…')->assertDontSee('Kopyala');
});
