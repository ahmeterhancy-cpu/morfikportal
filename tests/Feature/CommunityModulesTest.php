<?php

use App\Enums\ContactStatus;
use App\Models\Answer;
use App\Models\ContactMessage;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Favorite;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Question;
use App\Models\Review;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\QueuedResetPassword;
use App\Notifications\Transactional;
use Database\Seeders\ProductionSeeder;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(ProductionSeeder::class);
    $this->admin = User::factory()->create()->assignRole('yonetici');
    $this->teacher = User::factory()->create()->assignRole('egitmen');
    $this->assistant = User::factory()->create()->assignRole('asistan');
    $this->student = User::factory()->create(['name' => 'Ayşe Çağlar', 'phone' => '0533 123 45 67'])->assignRole('ogrenci');
    $this->course = Course::factory()->create(['instructor_id' => $this->teacher->id, 'title' => 'Bilinçaltı Kursu']);
});

// ---------- Öğrenciler ----------
it('öğrenciler: süzgeç sekmeleri, eğitim süzgeci ve boşluksuz telefon araması', function () {
    $idle = User::factory()->create(['name' => 'Pasif Öğrenci', 'email_verified_at' => null, 'created_at' => now()->subDays(60)])->assignRole('ogrenci');
    Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'source' => 'purchase', 'status' => 'active']);
    $plan = SubscriptionPlan::factory()->create();
    Subscription::create(['user_id' => $this->student->id, 'subscription_plan_id' => $plan->id, 'status' => 'active', 'starts_at' => now(), 'ends_at' => now()->addMonth()]);

    $this->actingAs($this->admin);
    $this->get('/yonetim/ogrenciler?filtre=aktif')->assertOk()->assertSee('Ayşe Çağlar')->assertDontSee('Pasif Öğrenci');
    $this->get('/yonetim/ogrenciler?filtre=abone')->assertSee('Ayşe Çağlar')->assertDontSee('Pasif Öğrenci');
    $this->get('/yonetim/ogrenciler?filtre=dogrulanmamis')->assertSee('Pasif Öğrenci')->assertDontSee('Ayşe Çağlar');
    $this->get('/yonetim/ogrenciler?filtre=yeni')->assertSee('Ayşe Çağlar')->assertDontSee('Pasif Öğrenci');
    $this->get('/yonetim/ogrenciler?kurs='.$this->course->id)->assertSee('Ayşe Çağlar')->assertDontSee('Pasif Öğrenci');
    $this->get('/yonetim/ogrenciler?q=05331234567')->assertSee('Ayşe Çağlar')->assertDontSee('Pasif Öğrenci');

    $csv = $this->get('/yonetim/ogrenciler/disa-aktar?filtre=dogrulanmamis')->streamedContent();
    expect($csv)->toContain($idle->email)->not->toContain($this->student->email);
    $this->actingAs($this->assistant)->get('/yonetim/ogrenciler')->assertForbidden();
});

it('öğrenci detayı: ilerleme, not, e-posta doğrulama, parola bağlantısı, süreli erişim', function () {
    Notification::fake();
    $lessons = Lesson::factory()->count(4)->create(['course_id' => $this->course->id]);
    $enrollment = Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'source' => 'purchase', 'status' => 'active']);
    LessonProgress::create(['user_id' => $this->student->id, 'lesson_id' => $lessons[0]->id, 'completed_at' => now()]);
    Order::factory()->paid()->create(['user_id' => $this->student->id, 'total' => 250000]);
    $this->student->forceFill(['email_verified_at' => null])->save();

    $this->actingAs($this->admin);
    $this->get('/yonetim/ogrenciler/'.$this->student->id)->assertOk()->assertSee('Bilinçaltı Kursu')->assertSee('1/4 ders · %25')->assertSee('₺2.500');

    $this->post('/yonetim/ogrenciler/'.$this->student->id.'/not', ['admin_note' => 'Telefonla arandı.'])->assertSessionHas('status');
    expect($this->student->fresh()->admin_note)->toBe('Telefonla arandı.');

    $this->post('/yonetim/ogrenciler/'.$this->student->id.'/dogrula')->assertSessionHas('status');
    expect($this->student->fresh()->hasVerifiedEmail())->toBeTrue();

    $this->post('/yonetim/ogrenciler/'.$this->student->id.'/parola-baglantisi')->assertSessionHas('status');
    Notification::assertSentTo($this->student, QueuedResetPassword::class);

    $other = Course::factory()->create();
    $this->post('/yonetim/ogrenciler/'.$this->student->id.'/erisim', ['course_id' => $other->id, 'ends_at' => now()->addDays(10)->format('Y-m-d')])->assertSessionHasNoErrors();
    expect(Enrollment::where('course_id', $other->id)->first()->ends_at->isSameDay(now()->addDays(10)))->toBeTrue();
    $this->post('/yonetim/ogrenciler/'.$this->student->id.'/erisim', ['course_id' => $other->id, 'ends_at' => '2000-01-01'])->assertSessionHasErrors('ends_at');

    $this->actingAs($this->assistant)->post('/yonetim/ogrenciler/'.$this->student->id.'/not', ['admin_note' => 'x'])->assertForbidden();
    expect($enrollment->fresh()->status->value)->toBe('active');
});

// ---------- Yorumlar & Soru-Cevap ----------
it('yorumlar: sayılar, arama, toplu onay; silme yalnız yönetici; eğitmen yalnız kendi kursunu toplu işler', function () {
    $foreign = Course::factory()->create(['title' => 'Yabancı Kurs']);
    $mine = Review::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'rating' => 5, 'body' => 'Çok faydalı oldu']);
    $other = Review::create(['user_id' => User::factory()->create()->id, 'course_id' => $foreign->id, 'rating' => 2, 'body' => 'Beklediğim gibi değil']);

    $this->actingAs($this->assistant)->get('/yonetim/yorumlar')->assertOk()->assertSee('Çok faydalı')->assertSee('Beklediğim');
    $this->get('/yonetim/yorumlar?q=faydal')->assertSee('Çok faydalı')->assertDontSee('Beklediğim');
    $this->get('/yonetim/yorumlar?puan=2')->assertSee('Beklediğim')->assertDontSee('Çok faydalı');

    $this->post('/yonetim/yorumlar/toplu', ['action' => 'delete', 'ids' => [$mine->id]])->assertForbidden();
    $this->delete('/yonetim/yorumlar/'.$mine->id)->assertForbidden();

    $this->actingAs($this->teacher)->post('/yonetim/yorumlar/toplu', ['action' => 'approve', 'ids' => [$mine->id, $other->id]])->assertSessionHas('status');
    expect($mine->fresh()->status->value)->toBe('approved')->and($other->fresh()->status->value)->toBe('pending');

    $this->actingAs($this->admin)->post('/yonetim/yorumlar/toplu', ['action' => 'delete', 'ids' => [$other->id]]);
    expect(Review::find($other->id))->toBeNull();
    $this->delete('/yonetim/yorumlar/'.$mine->id);
    expect(Review::count())->toBe(0);
});

it('soru yanıtlanınca yayınlanır ve öğrenciye kuyruklu bildirim gider; toplu reddetme ve yanıt silme', function () {
    Notification::fake();
    $q = Question::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'body' => 'Meditasyon kaç dakika?', 'status' => 'pending']);
    $q2 = Question::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'body' => 'Spam soru', 'status' => 'pending']);

    $this->actingAs($this->teacher)->get('/yonetim/sorular')->assertOk()->assertSee('Meditasyon kaç')->assertSee('Spam soru');
    $this->post('/yonetim/sorular/'.$q->id.'/yanit', ['body' => 'Günde 10 dakika ile başlayın.'])->assertSessionHas('status');
    expect($q->fresh()->status->value)->toBe('approved');
    Notification::assertSentTo($this->student, Transactional::class, fn ($n) => $n->template === 'question_answered');

    $this->post('/yonetim/sorular/toplu', ['action' => 'reject', 'ids' => [$q2->id]]);
    expect($q2->fresh()->status->value)->toBe('rejected');
    $this->get('/yonetim/sorular?durum=rejected')->assertSee('Spam soru')->assertDontSee('Meditasyon kaç');

    $answer = Answer::first();
    $this->actingAs($this->assistant)->delete('/yonetim/yanitlar/'.$answer->id)->assertForbidden();
    $this->actingAs($this->teacher)->delete('/yonetim/yanitlar/'.$answer->id)->assertSessionHas('status');
    expect(Answer::count())->toBe(0);
});

// ---------- İletişim mesajları ----------
it('mesajlar: arama, detay okundu yapar, e-postayla yanıt, toplu arşiv; silme yalnız yönetici', function () {
    Notification::fake();
    $m = ContactMessage::create(['name' => 'Ali Veli', 'email' => 'ali@example.com', 'subject' => 'Kurs hakkında', 'message' => 'Kurs ne zaman başlıyor?']);
    $n = ContactMessage::create(['name' => 'Zeynep Ak', 'email' => 'zeynep@example.com', 'message' => 'Fatura istiyorum.']);

    $this->actingAs($this->assistant)->get('/yonetim/mesajlar?q=fatura')->assertOk()->assertSee('Zeynep Ak')->assertDontSee('Ali Veli');
    $this->get('/yonetim/mesajlar/'.$m->id)->assertOk()->assertSee('Kurs ne zaman başlıyor?');
    expect($m->fresh()->status)->toBe(ContactStatus::Read);

    $this->post('/yonetim/mesajlar/'.$m->id.'/yanit', ['body' => "Merhaba,\n\nKurs 5 Ocak'ta başlıyor."])->assertSessionHas('status');
    $m->refresh();
    expect($m->status)->toBe(ContactStatus::Replied)->and($m->reply_body)->toContain('5 Ocak')->and($m->replied_by)->toBe($this->assistant->id);
    Notification::assertSentTo(new AnonymousNotifiable, Transactional::class, fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'ali@example.com' && $notification->template === 'contact_reply');

    $this->post('/yonetim/mesajlar/toplu', ['action' => 'archive', 'ids' => [$n->id]])->assertSessionHas('status');
    $this->get('/yonetim/mesajlar')->assertDontSee('Zeynep Ak');
    $this->get('/yonetim/mesajlar?durum=archived')->assertSee('Zeynep Ak');

    $this->delete('/yonetim/mesajlar/'.$n->id)->assertForbidden();
    $this->post('/yonetim/mesajlar/toplu', ['action' => 'delete', 'ids' => [$n->id]])->assertForbidden();
    $this->actingAs($this->admin)->delete('/yonetim/mesajlar/'.$n->id)->assertRedirect('/yonetim/mesajlar');
    expect(ContactMessage::count())->toBe(1);
    $this->actingAs($this->teacher)->get('/yonetim/mesajlar/'.$m->id)->assertForbidden();
});

// ---------- Bülten ----------
it('bülten: yönetici listeler, süzer, çıkarır; CSV kişiye özel ayrılma bağlantısı içerir; bağlantı aboneliği bitirir', function () {
    $a = NewsletterSubscriber::create(['email' => 'aktif@example.com', 'subscribed_at' => now()]);
    NewsletterSubscriber::create(['email' => 'eski@example.com', 'subscribed_at' => now()->subYear(), 'unsubscribed_at' => now()->subMonth()]);

    $this->actingAs($this->assistant)->get('/yonetim/bulten')->assertForbidden();
    $this->actingAs($this->admin)->get('/yonetim/bulten')->assertOk()->assertSee('aktif@example.com')->assertDontSee('eski@example.com');
    $this->get('/yonetim/bulten?durum=ayrilan')->assertSee('eski@example.com')->assertDontSee('aktif@example.com');

    $csv = $this->get('/yonetim/bulten/disa-aktar')->streamedContent();
    expect($csv)->toContain('aktif@example.com')->toContain('/bulten/ayril?')->not->toContain('eski@example.com');
    expect($this->get('/yonetim/mesajlar/aboneler.csv')->streamedContent())->toContain('aktif@example.com'); // eski adres çalışır

    preg_match('#https?://\S+/bulten/ayril\?[^",\s]+#', $csv, $match);
    $this->get($match[0].'x')->assertForbidden(); // imza bozuk
    $this->get($match[0])->assertOk()->assertSee('Bültenden ayrıldınız');
    expect($a->fresh()->unsubscribed_at)->not->toBeNull();

    // Ayrılan yeniden kaydolabilir
    $this->post('/bulten', ['email' => 'aktif@example.com'])->assertSessionHas('status');
    expect($a->fresh()->unsubscribed_at)->toBeNull();

    $this->put('/yonetim/bulten/'.$a->id, ['unsubscribed' => 1])->assertSessionHas('status');
    expect($a->fresh()->unsubscribed_at)->not->toBeNull();
    $this->delete('/yonetim/bulten/'.$a->id);
    expect(NewsletterSubscriber::count())->toBe(1);
});

// ---------- KVKK hesap kapatma ----------
it('hesap kapatma: öğrenci parolayla talep eder, geri çekebilir; yönetici onaylayınca veriler anonimleşir, sipariş kalır', function () {
    Notification::fake();
    $order = Order::factory()->paid()->create(['user_id' => $this->student->id]);
    Favorite::create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
    NewsletterSubscriber::create(['email' => strtolower($this->student->email), 'subscribed_at' => now()]);
    $email = $this->student->email;

    $this->actingAs($this->student)->get('/panel/hesabim')->assertOk()->assertSee('Hesap kapatma talebi oluştur');
    $this->post('/panel/hesabim/kapatma-talebi', ['password' => 'yanlis', 'confirm' => 1])->assertSessionHasErrors('password');
    $this->post('/panel/hesabim/kapatma-talebi', ['password' => 'password'])->assertSessionHasErrors('confirm');
    $this->post('/panel/hesabim/kapatma-talebi', ['password' => 'password', 'confirm' => 1, 'reason' => 'Artık kullanmıyorum'])->assertRedirect('/panel/hesabim');
    expect($this->student->fresh()->deletion_requested_at)->not->toBeNull();
    $this->delete('/panel/hesabim/kapatma-talebi');
    expect($this->student->fresh()->deletion_requested_at)->toBeNull();
    $this->post('/panel/hesabim/kapatma-talebi', ['password' => 'password', 'confirm' => 1, 'reason' => 'Artık kullanmıyorum']);

    $this->actingAs($this->assistant)->get('/yonetim/hesap-kapatma')->assertForbidden();
    $this->actingAs($this->admin)->get('/yonetim/hesap-kapatma')->assertOk()->assertSee('Ayşe Çağlar')->assertSee('Artık kullanmıyorum');
    $this->post('/yonetim/hesap-kapatma/'.$this->student->id.'/onayla')->assertSessionHas('status');

    $u = User::withTrashed()->find($this->student->id);
    expect($u->trashed())->toBeTrue()->and($u->email)->not->toBe($email)->and($u->name)->toContain('Silinmiş')
        ->and($u->phone)->toBeNull()->and($u->anonymized_at)->not->toBeNull()->and($u->roles)->toHaveCount(0);
    expect(Order::find($order->id)->user_id)->toBe($this->student->id)
        ->and(Favorite::count())->toBe(0)->and(NewsletterSubscriber::count())->toBe(0);
    Notification::assertSentTo(new AnonymousNotifiable, Transactional::class, fn ($n, $c, $notifiable) => $notifiable->routes['mail'] === $email && $n->template === 'account_closed');
    $this->get('/yonetim/hesap-kapatma')->assertSee('Silinmiş kullanıcı #'.$u->id);
});

it('hesap kapatma: ekip üyesi onaylanamaz; red talebi kapatır', function () {
    $this->teacher->forceFill(['deletion_requested_at' => now()])->save();
    $this->student->forceFill(['deletion_requested_at' => now()])->save();

    $this->actingAs($this->admin)->post('/yonetim/hesap-kapatma/'.$this->teacher->id.'/onayla')->assertSessionHasErrors('user');
    expect($this->teacher->fresh()->trashed())->toBeFalse();

    $this->post('/yonetim/hesap-kapatma/'.$this->student->id.'/reddet')->assertSessionHas('status');
    expect($this->student->fresh()->deletion_requested_at)->toBeNull();
    $this->post('/yonetim/hesap-kapatma/'.$this->student->id.'/onayla')->assertNotFound();
});

// ---------- Favoriler ----------
it('favoriler: kalp düğmesi ekler/çıkarır, Favorilerim listeler; ziyaretçiye giriş bağlantısı; yayında olmayan eklenmez', function () {
    $this->get('/egitimler/'.$this->course->slug)->assertOk()->assertSee('Favorilere eklemek için giriş yapın', false);

    $this->actingAs($this->student)->get('/egitimler')->assertOk()->assertSee('Favorilere ekle: '.$this->course->title, false);
    $this->postJson('/panel/favorilerim/'.$this->course->id)->assertOk()->assertJson(['favorited' => true]);
    $this->get('/egitimler/'.$this->course->slug)->assertSee('Favorilerden çıkar: '.$this->course->title, false);
    $this->get('/panel/favorilerim')->assertOk()->assertSee('Bilinçaltı Kursu');

    $this->post('/panel/favorilerim/'.$this->course->id)->assertRedirect();
    expect(Favorite::count())->toBe(0);
    $this->get('/panel/favorilerim')->assertSee('Henüz favoriniz yok');

    $draft = Course::factory()->draft()->create();
    $this->postJson('/panel/favorilerim/'.$draft->id)->assertNotFound();
});

// ---------- Panel Soru & Cevap ----------
it('panel soru & cevap: yalnız erişimi olan eğitime soru sorulur, yanıtlar listelenir', function () {
    $lesson = Lesson::factory()->create(['course_id' => $this->course->id, 'title' => 'Giriş Dersi']);
    $locked = Course::factory()->create();

    $this->actingAs($this->student)->get('/panel/sorularim')->assertOk()->assertSee('Soru sorabilmek için');
    $this->post('/panel/sorularim', ['course_id' => $this->course->id, 'body' => 'Erişimim yok ama soruyorum'])->assertForbidden();

    Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'source' => 'purchase', 'status' => 'active']);
    $this->post('/panel/sorularim', ['course_id' => $locked->id, 'body' => 'Kilitli kurs sorusu'])->assertForbidden();
    $this->post('/panel/sorularim', ['course_id' => $this->course->id, 'lesson_id' => $lesson->id, 'body' => 'Bu derste nefes nasıl?'])->assertRedirect();

    $q = Question::first();
    expect($q->lesson_id)->toBe($lesson->id)->and($q->status->value)->toBe('pending');
    $q->answers()->create(['user_id' => $this->teacher->id, 'body' => 'Dört saniye al, dört saniye ver.']);

    $this->get('/panel/sorularim')->assertSee('Bu derste nefes nasıl?')->assertSee('Giriş Dersi')->assertSee('Dört saniye al');
    $this->actingAs(User::factory()->create()->assignRole('ogrenci'))->get('/panel/sorularim')->assertDontSee('Bu derste nefes nasıl?');
});
