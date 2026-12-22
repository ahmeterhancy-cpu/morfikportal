<?php

use App\Actions\Checkout\CompleteOrder;
use App\Actions\Earnings\DistributePool;
use App\Actions\Earnings\SettlePayout;
use App\Actions\Orders\RefundOrder;
use App\Models\Course;
use App\Models\Earning;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Order;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\ProductionSeeder;

beforeEach(function () {
    $this->seed(ProductionSeeder::class);
    $this->travelTo(now()->setDate(2026, 11, 2)->setTime(12, 0));
    $this->buyer = User::factory()->create();
    $this->teacher = User::factory()->create(['name' => 'Ece Demir']);
    $this->teacher->assignRole('egitmen');
    $this->boss = User::factory()->create(['name' => 'Patron']);
    $this->boss->assignRole('yonetici');
    setting_set('commission.manager_user_id', $this->boss->id);
});

function setting_set(string $key, mixed $value): void
{
    app(App\Support\Settings::class)->set($key, $value);
}

function sell(object $product, int $total, int $discount = 0): Order
{
    $order = Order::factory()->create(['user_id' => test()->buyer->id, 'subtotal' => $total + $discount, 'discount_total' => $discount, 'total' => $total]);
    $order->items()->create(['purchasable_type' => $product->getMorphClass(), 'purchasable_id' => $product->id, 'title' => 'Kalem', 'unit_price' => $total + $discount, 'total' => $total + $discount]);
    app(CompleteOrder::class)->handle($order, 'fake', 'R'.$order->id, $total);

    return $order->refresh();
}

it('satışı sistem, yönetici ve eğitmen arasında varsayılan oranla böler', function () {
    $course = Course::factory()->create(['instructor_id' => $this->teacher->id, 'price' => 1000_00]);
    sell($course, 1000_00);

    expect(Earning::where('party', 'instructor')->sole())->amount->toBe(700_00)->user_id->toBe($this->teacher->id)
        ->and(Earning::where('party', 'manager')->sole())->amount->toBe(150_00)->user_id->toBe($this->boss->id)
        ->and(Earning::where('party', 'system')->sole()->amount)->toBe(150_00);
});

it('kurs bazlı oran varsayılanı ezer, geçersiz toplam yok sayılır', function () {
    $course = Course::factory()->create(['instructor_id' => $this->teacher->id, 'share_system_pct' => 10, 'share_manager_pct' => 10, 'share_instructor_pct' => 80]);
    sell($course, 1000_00);
    expect(Earning::where('party', 'instructor')->sole()->amount)->toBe(800_00);

    $bad = Course::factory()->create(['instructor_id' => $this->teacher->id, 'share_system_pct' => 10, 'share_manager_pct' => 10, 'share_instructor_pct' => 50]);
    sell($bad, 1000_00);
    expect(Earning::where('party', 'instructor')->latest('id')->first()->amount)->toBe(700_00);
});

it('taban kupon indirimi düşülmüş ödenen tutardır; yuvarlama farkı sistemde kalır', function () {
    $course = Course::factory()->create(['instructor_id' => $this->teacher->id]);
    sell($course, 801_01, discount: 198_99); // ödenen 801,01

    $i = Earning::where('party', 'instructor')->sole();
    $m = Earning::where('party', 'manager')->sole();
    $s = Earning::where('party', 'system')->sole();
    expect($i->base_amount)->toBe(801_01)->and($i->amount + $m->amount + $s->amount)->toBe(801_01);
});

it('eğitmeni olmayan üründe pay oluşmaz ve aynı sipariş çift yazılmaz', function () {
    sell(Course::factory()->create(['instructor_id' => null]), 500_00);
    expect(Earning::count())->toBe(0);

    $course = Course::factory()->create(['instructor_id' => $this->teacher->id]);
    $order = sell($course, 500_00);
    app(CompleteOrder::class)->handle($order, 'fake', 'R'.$order->id, 500_00);
    app(App\Services\Earnings\EarningsService::class)->record($order);
    expect(Earning::count())->toBe(3);
});

it('pay iade süresi dolana kadar bekler, sonra ödenebilir olur', function () {
    $course = Course::factory()->create(['instructor_id' => $this->teacher->id]);
    sell($course, 1000_00);

    expect(Earning::payable()->count())->toBe(0)->and(Earning::held()->where('party', 'instructor')->count())->toBe(1);
    $this->travel(15)->days();
    expect(Earning::payable()->where('party', 'instructor')->sum('amount'))->toBe(700_00);
});

it('iadede ödenmemiş pay iptal olur', function () {
    $course = Course::factory()->create(['instructor_id' => $this->teacher->id]);
    $order = sell($course, 1000_00);

    app(RefundOrder::class)->handle($order);

    expect(Earning::where('status', 'reversed')->count())->toBe(3)->and(Earning::where('status', 'open')->count())->toBe(0);
});

it('ödenmiş payın iadesi bir sonraki hakedişten düşülür', function () {
    $course = Course::factory()->create(['instructor_id' => $this->teacher->id]);
    $a = sell($course, 1000_00);
    $b = sell($course, 1000_00);
    $this->travel(15)->days();
    app(SettlePayout::class)->handle($this->teacher, $this->boss, 'dekont-1'); // 1400 TL ödendi

    app(RefundOrder::class)->handle($a);
    $adj = Earning::where('kind', 'adjustment')->where('party', 'instructor')->sole();
    expect($adj->amount)->toBe(-700_00)->and($adj->status)->toBe('open');

    sell($course, 1000_00);
    $this->travel(15)->days();
    // yeni satış (700) ile iade düzeltmesi (-700) birbirini götürür: ödenecek bakiye yok
    expect(app(SettlePayout::class)->handle($this->teacher, $this->boss))->toBeNull();

    sell($course, 1000_00);
    $this->travel(15)->days();
    expect(app(SettlePayout::class)->handle($this->teacher, $this->boss)->amount)->toBe(700_00);
});

it('abonelik satışı havuza girer, tamamlanan derse göre eğitmenlere dağıtılır', function () {
    $other = User::factory()->create();
    $other->assignRole('egitmen');
    $c1 = Course::factory()->create(['instructor_id' => $this->teacher->id, 'in_subscription' => true]);
    $c2 = Course::factory()->create(['instructor_id' => $other->id, 'in_subscription' => true]);
    $mk = fn (Course $c, int $n) => collect(range(1, $n))->each(fn () => LessonProgress::create(['user_id' => $this->buyer->id, 'lesson_id' => Lesson::factory()->create(['course_id' => $c->id])->id, 'completed_at' => now()]));
    $mk($c1, 3);
    $mk($c2, 1);

    $plan = SubscriptionPlan::factory()->create(['price' => 400_00]);
    sell($plan, 400_00);
    expect(Earning::where('party', 'pool')->sole()->amount)->toBe(280_00);

    expect(app(DistributePool::class)->handle())->toBe(0); // iade süresi dolmadı

    $this->travel(15)->days();
    LessonProgress::query()->update(['completed_at' => now()]); // dağıtım günü son 30 gün içinde
    expect(app(DistributePool::class)->handle())->toBe(1);

    expect(Earning::where('user_id', $this->teacher->id)->where('kind', 'subscription')->sole()->amount)->toBe(210_00)
        ->and(Earning::where('user_id', $other->id)->where('kind', 'subscription')->sole()->amount)->toBe(70_00)
        ->and(Earning::where('party', 'pool')->sole()->status)->toBe('distributed');
});

it('tamamlanan ders yoksa havuz bekler', function () {
    $plan = SubscriptionPlan::factory()->create(['price' => 400_00]);
    sell($plan, 400_00);
    $this->travel(15)->days();

    expect(app(DistributePool::class)->handle())->toBe(0)->and(Earning::where('party', 'pool')->sole()->status)->toBe('open');
});

it('yönetici eğitmene ödeme yapar; ödenebilir bakiye yoksa ödeme olmaz', function () {
    $course = Course::factory()->create(['instructor_id' => $this->teacher->id]);
    sell($course, 1000_00);

    $this->actingAs($this->boss)->post(route('admin.earnings.pay', $this->teacher))->assertSessionHas('error'); // iade süresi dolmadı

    $this->travel(15)->days();
    $this->actingAs($this->boss)->post(route('admin.earnings.pay', $this->teacher), ['reference' => 'EFT-42'])->assertSessionHas('status');

    expect(App\Models\Payout::sole())->amount->toBe(700_00)->reference->toBe('EFT-42')
        ->and(Earning::where('party', 'instructor')->sole()->status)->toBe('paid');
    $this->actingAs($this->boss)->post(route('admin.earnings.pay', $this->teacher))->assertSessionHas('error'); // ikinci kez ödenmez
    $this->actingAs($this->boss)->get(route('admin.earnings.index'))->assertOk()->assertSee('EFT-42');
});

it('hakediş ekranlarına yalnız yetkili erişir', function () {
    $this->actingAs($this->buyer)->get('/yonetim/kazanclarim')->assertForbidden();
    $this->actingAs($this->teacher)->get('/yonetim/hakedisler')->assertForbidden();
    $this->actingAs($this->teacher)->post(route('admin.earnings.pay', $this->teacher))->assertForbidden();
    $this->actingAs($this->boss)->get('/yonetim/kazanclarim')->assertForbidden(); // yönetici eğitmen değil
});

it('yönetici kendi IBAN bilgisini kaydeder; eğitmen bu uç noktayı kullanamaz', function () {
    $this->actingAs($this->boss)->put('/yonetim/hakedisler/iban', ['payout_iban' => 'TR12 3456', 'payout_holder' => 'Patron'])->assertSessionHasErrors('payout_iban');
    $this->actingAs($this->boss)->put('/yonetim/hakedisler/iban', ['payout_iban' => 'TR33 0006 1005 1978 6457 8413 26', 'payout_holder' => 'Patron'])->assertSessionDoesntHaveErrors();
    expect($this->boss->refresh()->payout_iban)->toBe('TR330006100519786457841326');
    $this->actingAs($this->boss)->get('/yonetim/hakedisler')->assertOk()->assertSee('Benim ödeme bilgilerim');
    $this->actingAs($this->teacher)->put('/yonetim/hakedisler/iban', ['payout_iban' => 'TR330006100519786457841326', 'payout_holder' => 'X'])->assertForbidden();
});

it('eğitmen yalnız kendi kazancını görür ve IBAN kaydeder', function () {
    $other = User::factory()->create(['name' => 'Başka Eğitmen']);
    $other->assignRole('egitmen');
    sell(Course::factory()->create(['instructor_id' => $this->teacher->id, 'title' => 'Benim Kursum']), 1000_00);
    sell(Course::factory()->create(['instructor_id' => $other->id, 'title' => 'Onun Kursu']), 2000_00);

    $this->actingAs($this->teacher)->get('/yonetim/kazanclarim')->assertOk()->assertSee('Benim Kursum')->assertDontSee('Onun Kursu');

    $this->actingAs($this->teacher)->put('/yonetim/kazanclarim', ['payout_iban' => 'TR12 3456', 'payout_holder' => 'Ece Demir'])->assertSessionHasErrors('payout_iban');
    $this->actingAs($this->teacher)->put('/yonetim/kazanclarim', ['payout_iban' => 'tr33 0006 1005 1978 6457 8413 26', 'payout_holder' => 'Ece Demir'])->assertSessionDoesntHaveErrors();
    expect($this->teacher->refresh()->payout_iban)->toBe('TR330006100519786457841326');
    expect(DB::table('users')->where('id', $this->teacher->id)->value('payout_iban'))->not->toContain('TR33'); // şifreli saklanır
});

it('yönetici ayarlardan oranları değiştirir; toplam 100 değilse reddedilir', function () {
    $base = ['site' => ['name' => 'Morfik Portal'], 'company' => ['title' => 'Morfik Portal'], 'payment' => ['bank_transfer_expiry_days' => 3],
        'appointments' => ['cancel_hours' => 24, 'reminder_hours' => 24, 'link_visible_minutes' => 15, 'min_lead_hours' => 12]];

    $this->actingAs($this->boss)->put('/yonetim/ayarlar', $base + ['commission' => ['system_pct' => 20, 'manager_pct' => 10, 'instructor_pct' => 60, 'hold_days' => 7, 'manager_user_id' => $this->boss->id]])->assertSessionHasErrors('commission.instructor_pct');
    $this->actingAs($this->boss)->put('/yonetim/ayarlar', $base + ['commission' => ['system_pct' => 20, 'manager_pct' => 10, 'instructor_pct' => 70, 'hold_days' => 7, 'manager_user_id' => $this->boss->id]])->assertSessionDoesntHaveErrors();

    sell(Course::factory()->create(['instructor_id' => $this->teacher->id]), 1000_00);
    expect(Earning::where('party', 'system')->sole()->amount)->toBe(200_00)->and(Earning::where('party', 'instructor')->sole()->available_at->toDateString())->toBe(now()->addDays(7)->toDateString());
});

it('kurs formu oranı kaydeder; toplam 100 değilse reddeder', function () {
    $course = Course::factory()->create(['instructor_id' => $this->teacher->id, 'price' => 100_00]);
    $payload = fn (array $s) => $s + ['title' => $course->title, 'price' => '100', 'status' => 'draft', 'instructor_id' => $this->teacher->id];

    $this->actingAs($this->boss)->put('/yonetim/kurslar/'.$course->id, $payload(['share_system_pct' => 10, 'share_manager_pct' => 10, 'share_instructor_pct' => 70]))->assertSessionHasErrors('share_instructor_pct');
    $this->actingAs($this->boss)->put('/yonetim/kurslar/'.$course->id, $payload(['share_system_pct' => 10, 'share_manager_pct' => 10, 'share_instructor_pct' => 80]))->assertSessionDoesntHaveErrors();
    expect($course->refresh()->share_instructor_pct)->toBe(80);

    $this->actingAs($this->boss)->put('/yonetim/kurslar/'.$course->id, $payload(['share_system_pct' => '', 'share_manager_pct' => '', 'share_instructor_pct' => '']))->assertSessionDoesntHaveErrors();
    expect($course->refresh()->share_instructor_pct)->toBeNull();
});
