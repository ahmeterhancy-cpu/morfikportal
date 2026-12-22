<?php

use App\Models\Cart;
use App\Models\ConsultingPackage;
use App\Models\Course;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Cart\CartSummary;
use Database\Seeders\ProductionSeeder;

beforeEach(function () {
    $this->seed(ProductionSeeder::class);
    $this->user = User::factory()->create()->assignRole('ogrenci');
});

function memberCart(User $user, array $models): Cart
{
    $cart = Cart::firstOrCreate(['user_id' => $user->id], ['token' => (string) Illuminate\Support\Str::uuid()]);
    foreach ($models as [$type, $model]) {
        $cart->items()->create(['purchasable_type' => $type, 'purchasable_id' => $model->id, 'quantity' => 1]);
    }

    return $cart;
}

it('üyelik planları 3.000 / 24.000 TL, maddeleri ve %10 üye indirimiyle yüklenir ve sayfada listelenir', function () {
    $monthly = SubscriptionPlan::where('slug', 'aylik')->firstOrFail();
    $yearly = SubscriptionPlan::where('slug', 'yillik')->firstOrFail();

    expect($monthly->price)->toBe(300000)->and($yearly->price)->toBe(2400000)
        ->and($monthly->member_discount)->toBe(10)->and($yearly->includes_all_courses)->toBeFalse()
        ->and($monthly->features)->toContain('Pandül çalışması');

    $this->get('/uyelik')->assertOk()
        ->assertSee('Ayda bir Zoom toplantısı (soru-cevap)')
        ->assertSee('Her ay bir Zoom toplantısı (soru-cevap)')
        ->assertSee('Ürünlerde ve online eğitimlerde %10 indirim')
        ->assertSee('₺3.000')->assertSee('₺24.000');
});

it('aktif üyeye mağaza ürünleri ve online eğitimlerde %10 indirim; etkinlik dışı satırlara ve üye olmayana uygulanmaz', function () {
    $product = Product::factory()->create(['price' => 1000_00]);
    $online = Course::factory()->create(['price' => 500_00]);
    $workshop = Course::factory()->inPerson()->create(['price' => 400_00]);
    $package = ConsultingPackage::factory()->create(['price' => 300_00]);
    $cart = memberCart($this->user, [['product', $product], ['course', $online], ['course', $workshop], ['consulting_package', $package]]);

    // Üye değil: indirim yok
    expect(CartSummary::for($cart->fresh(), $this->user)->subtotal)->toBe(2200_00);

    $plan = SubscriptionPlan::where('slug', 'aylik')->firstOrFail();
    $sub = Subscription::create(['user_id' => $this->user->id, 'subscription_plan_id' => $plan->id, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);

    $summary = CartSummary::for($cart->fresh(), $this->user);
    $byModel = $summary->lines->keyBy(fn ($l) => $l['model']::class.$l['model']->id);
    expect($byModel[Product::class.$product->id]['price'])->toBe(900_00)
        ->and($byModel[Product::class.$product->id]['member_discount'])->toBe(10)
        ->and($byModel[Course::class.$online->id]['price'])->toBe(450_00)
        ->and($byModel[Course::class.$workshop->id]['price'])->toBe(400_00)
        ->and($byModel[ConsultingPackage::class.$package->id]['price'])->toBe(300_00)
        ->and($summary->subtotal)->toBe(2050_00);

    $this->actingAs($this->user)->get('/sepet')->assertOk()->assertSee('Üye indirimi %10');

    // Süresi biten abonelik indirim vermez
    $sub->update(['ends_at' => now()->subMinute()]);
    expect(CartSummary::for($cart->fresh(), $this->user)->subtotal)->toBe(2200_00);
});

it('yönetici plan maddelerini ve üye indirimini girer', function () {
    $admin = User::factory()->create()->assignRole('yonetici');
    $this->actingAs($admin)->post('/yonetim/abonelikler', [
        'name' => 'Deneme planı', 'period' => 'monthly', 'price' => '1.500', 'member_discount' => '15', 'is_active' => '1',
        'features' => "  Birinci madde \n\nİkinci madde",
    ])->assertSessionHasNoErrors();

    $plan = SubscriptionPlan::where('name', 'Deneme planı')->firstOrFail();
    expect($plan->features)->toBe(['Birinci madde', 'İkinci madde'])->and($plan->member_discount)->toBe(15);

    $this->post('/yonetim/abonelikler', ['name' => 'Hatalı', 'period' => 'monthly', 'price' => '10', 'member_discount' => '95'])->assertSessionHasErrors('member_discount');
});
