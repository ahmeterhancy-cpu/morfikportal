<?php

use App\Actions\Checkout\ApproveBankTransfer;
use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\Category;
use App\Models\ConsultingPackage;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Cart\CartManager;
use App\Services\Cart\CartSummary;
use App\Services\Payment\FakeGateway;
use Database\Seeders\ProductionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(ProductionSeeder::class);
    App\Models\Page::where('kind', 'legal')->update(['status' => 'published', 'published_at' => now()]);
    $this->user = User::factory()->create()->assignRole('ogrenci');
});

function cartFor(User $user, ...$items): Cart
{
    $cart = Cart::firstOrCreate(['user_id' => $user->id], ['token' => (string) Illuminate\Support\Str::uuid()]);
    foreach ($items as [$type, $model]) {
        $cart->items()->create(['purchasable_type' => $type, 'purchasable_id' => $model->id]);
    }

    return $cart;
}

function checkoutPayload(string $method = 'card'): array
{
    return ['method' => $method, 'billing_name' => 'Ayşe Y.', 'billing_phone' => '0533', 'terms' => '1'];
}

function callback($test, Order $order, string $status = 'success', ?string $reference = null, ?int $amount = null, ?string $hash = null)
{
    $reference ??= 'REF-'.$order->number;
    $amount ??= $order->total;

    return $test->post('/odeme/bildirim', [
        'order_number' => $order->number, 'reference' => $reference, 'amount' => $amount, 'status' => $status,
        'hash' => $hash ?? FakeGateway::sign($order->number, $reference, $amount, $status),
    ]);
}

it('misafir sepete ekler, girişte sepet üyeye taşınır', function () {
    $course = Course::factory()->create(['price' => 1500_00]);

    $this->post('/sepet/ekle', ['type' => 'course', 'id' => $course->id])->assertRedirect('/sepet');
    expect(Cart::whereNull('user_id')->count())->toBe(1);
    $token = Cart::first()->token;
    $this->withUnencryptedCookie('mp_cart', $token)->get('/sepet')->assertOk()->assertSee($course->title)->assertSee('₺1.500');
    app(CartManager::class)->mergeGuestCartInto($this->user, $token);

    expect(Cart::count())->toBe(1)->and(Cart::first()->user_id)->toBe($this->user->id)->and(Cart::first()->items)->toHaveCount(1);
});

it('taslak, yüz yüze kurs ve sahip olunan kurs sepete eklenemez', function () {
    $this->actingAs($this->user);
    $draft = Course::factory()->draft()->create();
    $inPerson = Course::factory()->inPerson()->create();
    $owned = Course::factory()->create();
    Enrollment::create(['user_id' => $this->user->id, 'course_id' => $owned->id, 'source' => 'purchase']);

    foreach ([$draft, $inPerson, $owned] as $course) {
        $this->post('/sepet/ekle', ['type' => 'course', 'id' => $course->id])->assertSessionHas('cart_error');
    }
    expect(Cart::first()?->items()->count() ?? 0)->toBe(0);
});

it('dolu oturum sepete eklenemez, kontenjan kapalıysa eklenir', function () {
    $this->actingAs($this->user);
    $session = CourseSession::factory()->create(['capacity' => 1]);
    App\Models\Ticket::create(['user_id' => User::factory()->create()->id, 'course_session_id' => $session->id, 'code' => 'T1']);

    $this->post('/sepet/ekle', ['type' => 'course_session', 'id' => $session->id])->assertSessionHas('cart_error');

    config(['morfik.features.event_capacity' => false]);
    $this->post('/sepet/ekle', ['type' => 'course_session', 'id' => $session->id])->assertSessionMissing('cart_error');
});

it('kupon: yüzde, sabit, kapsam, minimum, süre ve limitler', function () {
    $cat = Category::factory()->create();
    $a = Course::factory()->create(['price' => 1000_00, 'category_id' => $cat->id]);
    $b = Course::factory()->create(['price' => 500_00]);
    $cart = cartFor($this->user, ['course', $a], ['course', $b]);
    $total = fn (string $code) => CartSummary::for(tap($cart)->update(['coupon_code' => $code])->fresh(), $this->user);

    Coupon::factory()->create(['code' => 'YUZDE10', 'value' => 10]);
    expect($total('YUZDE10')->discount)->toBe(150_00)->and($total('YUZDE10')->total)->toBe(1350_00);

    Coupon::factory()->fixed(200_00)->create(['code' => 'SABIT']);
    expect($total('SABIT')->discount)->toBe(200_00);

    Coupon::factory()->fixed(9999_00)->create(['code' => 'DEV']); // toplamı aşamaz
    expect($total('DEV')->total)->toBe(0);

    Coupon::factory()->create(['code' => 'KAT', 'value' => 50, 'scope' => 'category', 'scope_ids' => [$cat->id]]);
    expect($total('KAT')->discount)->toBe(500_00); // yalnız 1000'lik kurs

    Coupon::factory()->create(['code' => 'KURS', 'value' => 100, 'scope' => 'course', 'scope_ids' => [$b->id]]);
    expect($total('KURS')->discount)->toBe(500_00);

    Coupon::factory()->create(['code' => 'MIN', 'value' => 10, 'min_amount' => 5000_00]);
    expect($total('MIN')->couponError)->toContain('minimum');

    Coupon::factory()->create(['code' => 'ESKI', 'expires_at' => now()->subDay()]);
    expect($total('ESKI')->couponError)->toContain('süresi');

    Coupon::factory()->create(['code' => 'DOLU', 'max_uses' => 1, 'used_count' => 1]);
    expect($total('DOLU')->couponError)->toContain('limit');

    Coupon::factory()->create(['code' => 'PASIF', 'is_active' => false]);
    expect($total('PASIF')->couponError)->toContain('geçersiz')->and($total('YOKBOYLE')->discount)->toBe(0);
});

it('kupon uygulama ve kaldırma sepet ekranından çalışır', function () {
    Coupon::factory()->create(['code' => 'HOS10', 'value' => 10]);
    $course = Course::factory()->create(['price' => 1000_00]);
    $this->actingAs($this->user);
    cartFor($this->user, ['course', $course]);

    $this->post('/sepet/kupon', ['code' => 'yanlis'])->assertSessionHas('cart_error');
    $this->post('/sepet/kupon', ['code' => 'hos10'])->assertSessionHas('status');
    $this->get('/sepet')->assertSee('HOS10')->assertSee('₺900');
    $this->post('/sepet/kupon', ['remove' => 1])->assertSessionHas('status');
    expect(Cart::first()->coupon_code)->toBeNull();
});

it('yasal metinler yayımlanmadıkça ödeme kapalıdır', function () {
    App\Models\Page::where('slug', 'iade')->update(['status' => 'draft']);
    $this->actingAs($this->user);
    cartFor($this->user, ['course', Course::factory()->create()]);

    $this->get('/odeme')->assertRedirect('/sepet');
    $this->post('/odeme', checkoutPayload())->assertRedirect('/sepet')->assertSessionHas('cart_error');
    expect(Order::count())->toBe(0);
});

it('kart akışı: sipariş pending, callback ile ödenir, erişim açılır, kupon düşer', function () {
    $course = Course::factory()->create(['price' => 1000_00]);
    $coupon = Coupon::factory()->create(['code' => 'K10', 'value' => 10]);
    $this->actingAs($this->user);
    cartFor($this->user, ['course', $course])->update(['coupon_code' => 'K10']);

    $this->post('/odeme', checkoutPayload())->assertRedirect(url('/odeme/sahte/MP-1001'));

    $order = Order::first();
    expect($order->number)->toBe('MP-1001')->and($order->status)->toBe(OrderStatus::Pending)->and($order->total)->toBe(900_00)->and($order->discount_total)->toBe(100_00)
        ->and(Cart::first()->items)->toHaveCount(0)
        ->and(Enrollment::count())->toBe(0); // erişim yalnız callback ile

    $this->get('/odeme/sahte/MP-1001')->assertOk()->assertSee('Ödemeyi başarılı say');

    callback($this, $order)->assertOk();
    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Paid)->and($order->paid_at)->not->toBeNull()
        ->and(Enrollment::where('user_id', $this->user->id)->where('course_id', $course->id)->exists())->toBeTrue()
        ->and($coupon->fresh()->used_count)->toBe(1)->and($coupon->redemptions()->count())->toBe(1);
    $this->get('/odeme/sonuc/MP-1001')->assertSee('Ödemeniz alındı');
});

it('callback idempotent: aynı bildirim iki kez gelse tek erişim, tek ödeme, tek kupon', function () {
    $course = Course::factory()->create(['price' => 1000_00]);
    Coupon::factory()->create(['code' => 'K10', 'value' => 10]);
    $this->actingAs($this->user);
    cartFor($this->user, ['course', $course])->update(['coupon_code' => 'K10']);
    $this->post('/odeme', checkoutPayload());
    $order = Order::first();

    callback($this, $order)->assertOk();
    callback($this, $order)->assertOk();
    callback($this, $order, reference: 'BASKA-REF')->assertOk(); // farklı referans da ödenmiş siparişi tekrar teslim etmez

    expect(Enrollment::count())->toBe(1)->and(Payment::where('status', 'succeeded')->count())->toBe(1)->and(Coupon::first()->used_count)->toBe(1);
});

it('imzası hatalı bildirim reddedilir; tutar uyuşmazlığı teslim etmez; başarısız ödeme sipariş durumunu yazar', function () {
    $this->actingAs($this->user);
    cartFor($this->user, ['course', Course::factory()->create(['price' => 1000_00])]);
    $this->post('/odeme', checkoutPayload());
    $order = Order::first();

    callback($this, $order, hash: 'sahte-imza')->assertStatus(400);
    expect($order->fresh()->status)->toBe(OrderStatus::Pending);

    callback($this, $order, amount: 1)->assertOk();
    expect($order->fresh()->status)->toBe(OrderStatus::Pending)->and(Enrollment::count())->toBe(0)
        ->and(Payment::where('status', 'failed')->count())->toBe(1);

    callback($this, $order, status: 'failed')->assertOk();
    expect($order->fresh()->status)->toBe(OrderStatus::Failed);

    // Başarısız siparişe sonradan geçerli ödeme gelirse teslim edilir
    callback($this, $order, reference: 'RETRY-1')->assertOk();
    expect($order->fresh()->status)->toBe(OrderStatus::Paid)->and(Enrollment::count())->toBe(1);
});

it('iptal edilmiş siparişe ödeme işlenmez', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Cancelled, 'total' => 100]);

    callback($this, $order)->assertOk();

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)->and(Payment::where('status', 'succeeded')->count())->toBe(0);
});

it('havale akışı: bekleyen sipariş, dekont yükleme, yönetici onayıyla teslim', function () {
    Storage::fake('local');
    $course = Course::factory()->create(['price' => 800_00]);
    $this->actingAs($this->user);
    cartFor($this->user, ['course', $course]);

    $this->post('/odeme', checkoutPayload('bank_transfer'))->assertRedirect('/odeme/havale/MP-1001');
    $order = Order::first();
    expect($order->expires_at->isFuture())->toBeTrue()->and($order->expires_at->diffInDays(now(), true))->toBeGreaterThan(2);

    $this->get('/odeme/havale/MP-1001')->assertOk()->assertSee('Dekont yükle');
    $this->post('/odeme/havale/MP-1001/dekont', ['receipt' => UploadedFile::fake()->image('dekont.png')])->assertSessionHas('status');
    $this->post('/odeme/havale/MP-1001/dekont', ['receipt' => UploadedFile::fake()->create('virus.exe', 10)])->assertSessionHasErrors('receipt');
    expect($order->bankTransfers)->toHaveCount(1);
    Storage::disk('local')->assertExists($order->bankTransfers->first()->receipt_path);

    $admin = User::factory()->create()->assignRole('yonetici');
    expect(app(ApproveBankTransfer::class)->handle($order, $admin))->toBe('completed')->and(app(ApproveBankTransfer::class)->handle($order, $admin))->toBe('already_paid');

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)->and(Enrollment::count())->toBe(1)->and($order->bankTransfers()->first()->approved_by)->toBe($admin->id);
});

it('havale reddi siparişi iptal eder', function () {
    $order = Order::factory()->create(['payment_method' => 'bank_transfer']);
    $order->bankTransfers()->create([]);

    app(ApproveBankTransfer::class)->reject($order, User::factory()->create(), 'Tutar eksik');

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled);
});

it('bilet, danışmanlık kredisi ve abonelik teslim edilir; abonelik yenilemesi süreye eklenir', function () {
    $session = CourseSession::factory()->create(['capacity' => 10]);
    $package = ConsultingPackage::factory()->create(['sessions_count' => 3, 'validity_days' => 100]);
    $plan = SubscriptionPlan::factory()->create(['period' => 'yearly', 'price' => 6000_00]);
    $this->actingAs($this->user);
    cartFor($this->user, ['course_session', $session], ['consulting_package', $package], ['subscription_plan', $plan]);

    $this->post('/odeme', checkoutPayload());
    callback($this, Order::first())->assertOk();

    $user = $this->user->fresh();
    expect($user->tickets)->toHaveCount(1)->and($user->tickets->first()->code)->toHaveLength(10)
        ->and($user->enrollments()->where('course_id', $session->course_id)->exists())->toBeTrue()
        ->and($user->consultingCredits->first()->remaining)->toBe(3)
        ->and($user->consultingCredits->first()->expires_at->isFuture())->toBeTrue()
        ->and($user->subscriptions)->toHaveCount(1)->and($user->subscriptions->first()->isActive())->toBeTrue();

    $firstEnd = $user->subscriptions->first()->ends_at;
    cartFor($user->fresh(), ['subscription_plan', $plan]); // ikinci sepet (ilki temizlendi → aynı kullanıcı sepeti yeniden kullanılır)
    $this->post('/odeme', checkoutPayload());
    callback($this, Order::latest('id')->first(), reference: 'REF-2')->assertOk();

    expect($user->subscriptions()->count())->toBe(2)->and($user->subscriptions()->orderByDesc('ends_at')->first()->starts_at->equalTo($firstEnd))->toBeTrue();
});

it('kontenjan ödeme anında dolmuşsa bilet verilir ve sipariş kalemi işaretlenir', function () {
    $session = CourseSession::factory()->create(['capacity' => 1]);
    $this->actingAs($this->user);
    cartFor($this->user, ['course_session', $session]);
    $this->post('/odeme', checkoutPayload());
    $order = Order::first();

    App\Models\Ticket::create(['user_id' => User::factory()->create()->id, 'course_session_id' => $session->id, 'code' => 'BASKA']); // başkası araya girdi
    callback($this, $order)->assertOk();

    expect($this->user->tickets()->count())->toBe(1)->and($order->items->first()->fresh()->meta)->toBe(['overbooked' => true]);
});

it('ödeme doğrulanmamış e-postayla yapılamaz', function () {
    $unverified = User::factory()->unverified()->create();
    $this->actingAs($unverified)->get('/odeme')->assertRedirect('/eposta-dogrula');
});

it('bakım modunda ödeme bildirimi işlenir', function () {
    $course = Course::factory()->create(['price' => 100_00]);
    $this->actingAs($this->user);
    cartFor($this->user, ['course', $course]);
    $this->post('/odeme', checkoutPayload());
    $order = Order::first();

    $this->artisan('down');
    callback($this, $order)->assertOk();
    $this->artisan('up');

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
});

it('Tiko yapılandırılmadan bildirim kabul etmez', function () {
    config(['morfik.payment.driver' => 'tiko']);

    $this->post('/odeme/bildirim', ['order_number' => 'MP-1', 'status' => 'success'])->assertStatus(400);
});
