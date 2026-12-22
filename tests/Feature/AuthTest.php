<?php

use App\Enums\ConsentType;
use App\Models\Consent;
use App\Models\Page;
use App\Models\User;
use App\Notifications\QueuedResetPassword;
use App\Notifications\VerificationCodeNotification;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

function publishLegal(): void
{
    Page::where('kind', 'legal')->update(['status' => 'published', 'published_at' => now()]);
}

function registerPayload(array $over = []): array
{
    return $over + ['name' => 'Ayşe Demir', 'email' => 'Ayse@Example.com', 'phone' => '0533 111 22 33', 'password' => 'sifre1234', 'password_confirmation' => 'sifre1234', 'kvkk' => '1'];
}

beforeEach(fn () => $this->seed(ProductionSeeder::class));

it('yasal metinler yayımlanmadıkça kayıt kapalıdır', function () {
    $this->get('/kayit')->assertOk()->assertSee('Kayıt şu an kapalı');
    $this->post('/kayit', registerPayload())->assertSessionHasErrors('email');
    expect(User::where('email', 'ayse@example.com')->exists())->toBeFalse();
});

it('kayıt öğrenci oluşturur, onayları yazar, kod gönderir ve doğrulamaya yönlendirir', function () {
    publishLegal();
    Notification::fake();

    $this->post('/kayit', registerPayload(['etk' => '1']))->assertRedirect('/eposta-dogrula');

    $user = User::where('email', 'ayse@example.com')->firstOrFail();
    expect($user->email)->toBe('ayse@example.com')->and($user->phone)->toBe('0533 111 22 33')->and($user->hasRole('ogrenci'))->toBeTrue()->and($user->hasVerifiedEmail())->toBeFalse()
        ->and(Consent::where('user_id', $user->id)->where('type', ConsentType::Kvkk->value)->where('granted', true)->exists())->toBeTrue()
        ->and(Consent::where('user_id', $user->id)->where('type', ConsentType::Etk->value)->where('granted', true)->exists())->toBeTrue();
    Notification::assertSentTo($user, VerificationCodeNotification::class);
    $this->assertAuthenticatedAs($user);
});

it('kayıt doğrulaması: KVKK zorunlu, parola kuralı, tekil e-posta', function () {
    publishLegal();

    $this->post('/kayit', registerPayload(['kvkk' => null]))->assertSessionHasErrors('kvkk');
    $this->post('/kayit', registerPayload(['password' => 'kisa', 'password_confirmation' => 'kisa']))->assertSessionHasErrors('password');
    $this->post('/kayit', registerPayload(['password' => 'sadeceharfler', 'password_confirmation' => 'sadeceharfler']))->assertSessionHasErrors('password');

    User::factory()->create(['email' => 'ayse@example.com']);
    $this->post('/kayit', registerPayload())->assertSessionHasErrors('email');
});

it('doğru kod e-postayı doğrular, yanlış kod sayılır ve 5 denemede kilitlenir', function () {
    $code = null;
    Notification::fake();
    $user = User::factory()->unverified()->create();
    app(App\Services\Auth\EmailVerificationCode::class)->send($user);
    Notification::assertSentTo($user, VerificationCodeNotification::class, function ($n) use (&$code) {
        $code = (fn () => $this->code)->call($n);

        return true;
    });

    $this->actingAs($user);
    foreach (range(1, 5) as $i) {
        $this->post('/eposta-dogrula', ['code' => '000000'])->assertSessionHasErrors('code');
    }
    $this->post('/eposta-dogrula', ['code' => $code])->assertSessionHasErrors('code'); // kilitli: doğru kod bile geçmez
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();

    $user->forceFill(['email_verification_attempts' => 0])->save();
    $this->post('/eposta-dogrula', ['code' => $code])->assertRedirect('/panel');
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue()->and($user->fresh()->email_verification_code)->toBeNull();
});

it('süresi dolan kod reddedilir ve yeniden gönderim 1 dakika sınırlıdır', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();
    $codes = app(App\Services\Auth\EmailVerificationCode::class);
    $codes->send($user);

    $this->actingAs($user)->post('/eposta-dogrula/yeniden')->assertSessionHasErrors('code');

    $this->travel(2)->minutes();
    $this->post('/eposta-dogrula/yeniden')->assertSessionHas('status');

    $this->travel(20)->minutes();
    $this->post('/eposta-dogrula', ['code' => '123456'])->assertSessionHasErrors('code');
});

it('doğrulanmamış kullanıcı panele giremez, misafir girişe yönlenir', function () {
    $this->get('/panel')->assertRedirect('/giris');

    $this->actingAs(User::factory()->unverified()->create())->get('/panel')->assertRedirect('/eposta-dogrula');
});

it('giriş role göre yönlendirir ve son girişi kaydeder', function () {
    $ogrenci = User::factory()->create(['password' => Hash::make('sifre1234')])->assignRole('ogrenci');
    $admin = User::factory()->create(['password' => Hash::make('sifre1234')])->assignRole('yonetici');

    $this->post('/giris', ['email' => $ogrenci->email, 'password' => 'sifre1234'])->assertRedirect('/panel');
    expect($ogrenci->fresh()->last_login_at)->not->toBeNull();

    $this->post('/cikis')->assertRedirect();
    $this->post('/giris', ['email' => $admin->email, 'password' => 'sifre1234'])->assertRedirect('/yonetim');
});

it('yanlış parola reddedilir ve giriş denemeleri sınırlanır', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $i) {
        $this->post('/giris', ['email' => $user->email, 'password' => 'yanlis'])->assertSessionHasErrors('email');
    }
    $this->post('/giris', ['email' => $user->email, 'password' => 'yanlis'])->assertStatus(429);
});

it('parola sıfırlama e-postası kuyruğa alınır ve sıfırlama çalışır', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'unut@example.com']);

    $this->post('/sifremi-unuttum', ['email' => 'unut@example.com'])->assertSessionHas('status');
    Notification::assertSentTo($user, QueuedResetPassword::class, function ($n) use ($user) {
        expect($n)->toBeInstanceOf(Illuminate\Contracts\Queue\ShouldQueue::class);
        $this->post('/sifre-sifirla', ['token' => $n->token, 'email' => $user->email, 'password' => 'yenisifre12', 'password_confirmation' => 'yenisifre12'])->assertRedirect('/giris');

        return true;
    });

    expect(Hash::check('yenisifre12', $user->fresh()->password))->toBeTrue();
});

it('hesabım: profil, e-posta değişimi doğrulamayı sıfırlar, parola ve ETK izni', function () {
    Notification::fake();
    $user = User::factory()->create(['password' => Hash::make('eskisifre1')])->assignRole('ogrenci');
    $this->actingAs($user);

    $this->get('/panel/hesabim')->assertOk()->assertSee('Profil');

    $this->put('/panel/hesabim/profil', ['name' => 'Yeni Ad', 'email' => $user->email, 'phone' => '0533 999 99 99'])->assertSessionHasNoErrors();
    expect($user->fresh()->name)->toBe('Yeni Ad')->and($user->fresh()->hasVerifiedEmail())->toBeTrue();

    $this->put('/panel/hesabim/profil', ['name' => 'Yeni Ad', 'email' => 'yeni@example.com']);
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user->fresh(), VerificationCodeNotification::class);

    $user->markEmailAsVerified();
    $this->put('/panel/hesabim/sifre', ['current_password' => 'yanlis', 'password' => 'yenisifre12', 'password_confirmation' => 'yenisifre12'])->assertSessionHasErrors('current_password', errorBag: 'updatePassword');
    $this->put('/panel/hesabim/sifre', ['current_password' => 'eskisifre1', 'password' => 'yenisifre12', 'password_confirmation' => 'yenisifre12'])->assertSessionHasNoErrors();
    expect(Hash::check('yenisifre12', $user->fresh()->password))->toBeTrue();

    $this->post('/panel/hesabim/izinler', ['etk' => '1']);
    $this->post('/panel/hesabim/izinler', []);
    expect(Consent::where('user_id', $user->id)->where('type', 'etk')->orderBy('id')->pluck('granted')->all())->toBe([true, false]);
});
