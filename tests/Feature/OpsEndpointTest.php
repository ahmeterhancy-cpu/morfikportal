<?php

use App\Models\OpsLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

const OPS_TOKEN = 'test-ops-token-1234567890';
const OPS_IP = '203.0.113.10';

beforeEach(function () {
    config([
        'morfik.ops.token' => OPS_TOKEN,
        'morfik.ops.allowed_ips' => [OPS_IP],
        'morfik.ops.max_attempts' => 3,
        'morfik.ops.decay_seconds' => 900,
    ]);
    Cache::store('file')->flush();
});

afterEach(function () {
    Cache::store('file')->flush();
    @unlink(storage_path('framework/down'));
});

function ops(string $action, array $headers = [], string $ip = OPS_IP, string $method = 'POST')
{
    $headers += ['X-Ops-Token' => OPS_TOKEN];

    return test()->withServerVariables(['REMOTE_ADDR' => $ip])
        ->withHeaders($headers)
        ->json($method, "/_ops/{$action}");
}

it('token tanımlı değilse 404 döner', function () {
    config(['morfik.ops.token' => null]);

    ops('health')->assertNotFound();
});

it('token başlığı yoksa reddeder', function () {
    ops('health', ['X-Ops-Token' => ''])->assertForbidden();
});

it('yanlış token ile reddeder ve kaydeder', function () {
    ops('health', ['X-Ops-Token' => 'yanlis'])->assertForbidden();

    expect(OpsLog::where('status', 'denied')->count())->toBe(1);
});

it('izinli olmayan IP\'yi doğru token ile bile reddeder', function () {
    ops('health', ip: '198.51.100.7')->assertForbidden();
});

it('izinli IP listesi boşsa herkesi reddeder', function () {
    config(['morfik.ops.allowed_ips' => []]);

    ops('health')->assertForbidden();
});

it('yanlış denemeleri sınırlar ve doğru token ile bile kilitli kalır', function () {
    foreach (range(1, 3) as $i) {
        ops('health', ['X-Ops-Token' => 'yanlis'])->assertForbidden();
    }

    ops('health')->assertStatus(429)->assertHeader('Retry-After');
    expect(OpsLog::where('status', 'throttled')->exists())->toBeTrue();
});

it('listede olmayan eylemi kabul etmez', function () {
    ops('db-wipe')->assertNotFound();
    ops('tinker')->assertNotFound();
});

it('health durumu döndürür ve kaydeder', function () {
    ops('health', method: 'GET')
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('data.database', 'ok')
        ->assertJsonPath('data.timezone', 'Asia/Famagusta');

    $log = OpsLog::latest('id')->first();
    expect($log->action)->toBe('health')
        ->and($log->status)->toBe('success')
        ->and($log->ip)->toBe(OPS_IP);
});

it('komut eylemlerini GET ile çalıştırmaz', function () {
    ops('migrate', method: 'GET')->assertStatus(405);
});

it('eylemi ilgili artisan komutuna eşler', function (string $action, string $command, array $params) {
    Artisan::shouldReceive('call')->once()->with($command, $params)->andReturn(0);
    Artisan::shouldReceive('output')->andReturn('tamam');

    ops($action)->assertOk()->assertJsonPath('output', 'tamam');
})->with([
    ['migrate', 'migrate', ['--force' => true]],
    ['optimize', 'optimize', []],
    ['optimize-clear', 'optimize:clear', []],
    ['queue-restart', 'queue:restart', []],
    ['seed-required', 'db:seed', ['--class' => Database\Seeders\ProductionSeeder::class, '--force' => true]],
]);

it('başarısız komutu 500 ile bildirir', function () {
    Artisan::shouldReceive('call')->once()->andReturn(1);
    Artisan::shouldReceive('output')->andReturn('hata');

    ops('migrate')->assertStatus(500)->assertJsonPath('ok', false);
    expect(OpsLog::where('status', 'failed')->exists())->toBeTrue();
});

it('seed-required rolleri idempotent oluşturur', function () {
    ops('seed-required')->assertOk();
    ops('seed-required')->assertOk();

    expect(Spatie\Permission\Models\Role::pluck('name')->sort()->values()->all())
        ->toBe(['asistan', 'egitmen', 'ogrenci', 'yonetici']);
});

it('bakım modunda ops erişilebilir kalır, site 503 döner', function () {
    ops('down')->assertOk();
    expect(app()->isDownForMaintenance())->toBeTrue();

    $this->get('/')->assertStatus(503);
    ops('health')->assertOk()->assertJsonPath('data.maintenance', true);

    ops('up')->assertOk();
    expect(app()->isDownForMaintenance())->toBeFalse();
    $this->get('/')->assertOk();
});

it('make-admin kayıtlı kullanıcıya yönetici rolü verir; kayıtsız e-postada hata döner', function () {
    $this->seed(Database\Seeders\RoleSeeder::class);
    $user = App\Models\User::factory()->unverified()->create(['email' => 'ilk@morfik.test']);

    config(['morfik.ops.admin_email' => 'yok@morfik.test']);
    ops('make-admin')->assertStatus(500)->assertJsonPath('ok', false);

    config(['morfik.ops.admin_email' => 'ilk@morfik.test']);
    ops('make-admin')->assertOk();
    expect($user->fresh()->hasRole('yonetici'))->toBeTrue()
        ->and($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('make-admin: kullanıcı yoksa ve geçici parola verilmişse hesabı oluşturur (parola çıktıda yok); kısa parola reddedilir', function () {
    $this->seed(Database\Seeders\RoleSeeder::class);
    config(['morfik.ops.admin_email' => 'ilk.yonetici@morfikportal.com', 'morfik.ops.admin_password' => 'kisa']);
    ops('make-admin')->assertStatus(500);
    expect(App\Models\User::where('email', 'ilk.yonetici@morfikportal.com')->exists())->toBeFalse();

    config(['morfik.ops.admin_password' => 'GeciciParola-2030']);
    $response = ops('make-admin')->assertOk();
    $user = App\Models\User::where('email', 'ilk.yonetici@morfikportal.com')->first();

    expect($user->hasRole('yonetici'))->toBeTrue()->and($user->hasVerifiedEmail())->toBeTrue()
        ->and(Illuminate\Support\Facades\Hash::check('GeciciParola-2030', $user->password))->toBeTrue()
        ->and($response->getContent())->not->toContain('GeciciParola-2030');

    $this->post('/giris', ['email' => 'ilk.yonetici@morfikportal.com', 'password' => 'GeciciParola-2030'])->assertRedirect('/yonetim');
});

it('down: bakım gizli adresi tanımlıysa yönetici o adresle siteye girebilir', function () {
    config(['morfik.ops.maintenance_secret' => 'gizli-giris-2030']);
    ops('down')->assertOk();

    $this->get('/')->assertStatus(503);
    $this->get('/gizli-giris-2030')->assertRedirect('/')->assertCookie('laravel_maintenance');
    ops('up')->assertOk();
});
