<?php

use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\Earning;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\Transactional;
use App\Services\Maintenance\ScheduledTasks;
use App\Services\Payment\FakeGateway;
use App\Support\Settings;
use Database\Seeders\ProductionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->seed(ProductionSeeder::class);
    App\Models\Page::where('kind', 'legal')->update(['status' => 'published', 'published_at' => now()]);
    $this->user = User::factory()->create()->assignRole('ogrenci');
    app(Settings::class)->set('shipping.kktc', ['fee' => 9000, 'free_over' => 150000]);
    app(Settings::class)->set('shipping.tr', ['fee' => 15000, 'free_over' => 0]);
});

function shopCart(User $user, array $lines): Cart
{
    $cart = Cart::firstOrCreate(['user_id' => $user->id], ['token' => (string) Illuminate\Support\Str::uuid()]);
    foreach ($lines as [$product, $qty]) {
        $cart->items()->create(['purchasable_type' => 'product', 'purchasable_id' => $product->id, 'quantity' => $qty]);
    }

    return $cart;
}

function shopShipping(string $region = 'kktc'): array
{
    return ['ship_region' => $region, 'ship_name' => 'Ayşe Yılmaz', 'ship_phone' => '0533 000 00 00', 'ship_city' => 'Gazimağusa', 'ship_district' => 'Merkez', 'ship_address' => 'Örnek sok. 1'];
}

function shopPay($test, Order $order): void
{
    $ref = 'REF-'.$order->number;
    $test->post('/odeme/bildirim', ['order_number' => $order->number, 'reference' => $ref, 'amount' => $order->total, 'status' => 'success',
        'hash' => FakeGateway::sign($order->number, $ref, $order->total, 'success')]);
}

$base = ['method' => 'card', 'billing_name' => 'Ayşe Y.', 'billing_phone' => '0533', 'terms' => '1'];

it('mağaza: sekmeler süzer, kitaplar yönlenir, satılamayan ürün "Yakında" / "Tükendi" görünür', function () {
    $book = Product::factory()->book()->create(['title' => 'Zihin Kitabı']);
    $phys = Product::factory()->physical(0)->create(['title' => 'Kristal Kutu']);
    Product::factory()->create(['title' => 'Taslak Ürün', 'is_published' => false]);
    Product::factory()->book()->create(['title' => 'Gelecek Kitap', 'price' => 0, 'file_path' => null]);

    $this->get('/magaza')->assertOk()->assertSee('Zihin Kitabı')->assertSee('Kristal Kutu')->assertSee('Tükendi')->assertSee('Yakında')->assertDontSee('Taslak Ürün');
    $this->get('/magaza?tur=fiziksel')->assertSee('Kristal Kutu')->assertDontSee('Zihin Kitabı');
    $this->get('/magaza?tur=kitap')->assertSee('Zihin Kitabı')->assertDontSee('Kristal Kutu');
    $this->get('/kitaplar')->assertRedirect('/magaza?tur=kitap');
    $this->get('/magaza/'.$book->slug)->assertOk()->assertSee('Sepete ekle');
    $this->get('/magaza/'.$phys->slug)->assertOk()->assertDontSee('Sepete ekle');
});

it('mağaza modülü kapalıysa sayfalar 404 ve menüden kalkar', function () {
    app(Settings::class)->set('features.shop', false);
    $this->get('/magaza')->assertNotFound();
    $this->get('/')->assertDontSee('href="'.url('/magaza').'"', false);
    $this->actingAs($this->user)->get('/panel/dosyalarim')->assertNotFound();
});

it('sepet: fiziksel ürün adetli, stok sınırı; dijital tek adet, sahip olunan tekrar alınamaz', function () {
    $this->actingAs($this->user);
    $phys = Product::factory()->physical(2)->create();
    $digital = Product::factory()->create();

    $this->post('/sepet/ekle', ['type' => 'product', 'id' => $phys->id]);
    $this->post('/sepet/ekle', ['type' => 'product', 'id' => $phys->id]);
    expect(Cart::first()->items()->first()->quantity)->toBe(2);
    $this->post('/sepet/ekle', ['type' => 'product', 'id' => $phys->id])->assertSessionHas('cart_error'); // 3 > stok
    $line = Cart::first()->items()->first();
    $this->patch('/sepet/'.$line->id, ['quantity' => 5])->assertSessionHas('cart_error');
    $this->patch('/sepet/'.$line->id, ['quantity' => 1])->assertSessionHas('status');

    $this->post('/sepet/ekle', ['type' => 'product', 'id' => $digital->id])->assertRedirect('/sepet');
    $digitalLine = Cart::first()->items()->where('purchasable_id', $digital->id)->first();
    $this->patch('/sepet/'.$digitalLine->id, ['quantity' => 2])->assertSessionHas('cart_error');

    $paid = Order::factory()->create(['user_id' => $this->user->id, 'status' => OrderStatus::Paid]);
    $paid->items()->create(['purchasable_type' => 'product', 'purchasable_id' => $digital->id, 'title' => 'x', 'unit_price' => 1, 'total' => 1]);
    Cart::first()->items()->delete();
    $this->post('/sepet/ekle', ['type' => 'product', 'id' => $digital->id])->assertSessionHas('cart_error');
});

it('fiziksel sipariş: adres zorunlu, bölge ücreti eklenir, eşik üstü ücretsiz, stok ayrılır', function () use ($base) {
    $this->actingAs($this->user);
    $phys = Product::factory()->physical(5)->create(['price' => 50000]);
    shopCart($this->user, [[$phys, 2]]);

    $this->post('/odeme', $base)->assertSessionHasErrors(['ship_region', 'ship_address']);

    $this->post('/odeme', $base + shopShipping('tr'))->assertRedirect();
    $order = Order::latest('id')->first();
    expect($order->subtotal)->toBe(100000)->and($order->shipping_total)->toBe(15000)->and($order->total)->toBe(115000)
        ->and($order->shipping['city'])->toBe('Gazimağusa')->and($order->items->first()->quantity)->toBe(2)
        ->and($phys->fresh()->stock)->toBe(3);

    shopCart($this->user, [[$phys, 3]]);
    $this->post('/odeme', $base + shopShipping('kktc'))->assertRedirect();
    $free = Order::latest('id')->first();
    expect($free->shipping_total)->toBe(0)->and($free->total)->toBe(150000)->and($phys->fresh()->stock)->toBe(0); // 1.500 eşiği
});

it('stok yetmezse sipariş oluşmaz; iptal ve süre dolumu stoğu bir kez geri verir', function () use ($base) {
    $this->actingAs($this->user);
    $phys = Product::factory()->physical(1)->create();
    shopCart($this->user, [[$phys, 1]]);
    $phys->update(['stock' => 0]); // sepete eklendikten sonra tükendi
    $this->post('/odeme', $base + shopShipping())->assertRedirect('/sepet')->assertSessionHas('cart_error');
    expect(Order::count())->toBe(0);

    $phys->update(['stock' => 3]);
    $this->post('/odeme', $base + shopShipping());
    $order = Order::latest('id')->first();
    expect($phys->fresh()->stock)->toBe(2);

    $order->update(['status' => OrderStatus::Cancelled]);
    $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]); // ikinci kez geri vermez
    expect($phys->fresh()->stock)->toBe(3);

    shopCart($this->user, [[$phys, 2]]);
    $this->post('/odeme', $base + shopShipping());
    expect($phys->fresh()->stock)->toBe(1);
    $this->travel(2)->hours();
    expect(app(ScheduledTasks::class)->cancelExpiredOrders())->toBe(1)->and($phys->fresh()->stock)->toBe(3);
});

it('ödenen fiziksel sipariş kargo bekler; yönetici takip no girince müşteri bir kez bilgilendirilir', function () use ($base) {
    Notification::fake();
    $this->actingAs($this->user);
    $phys = Product::factory()->physical(5)->create();
    shopCart($this->user, [[$phys, 1]]);
    $this->post('/odeme', $base + shopShipping());
    $order = Order::latest('id')->first();
    shopPay($this, $order);
    expect($order->fresh())->status->toBe(OrderStatus::Paid)->shipping_status->toBe('pending');

    $admin = User::factory()->create()->assignRole('yonetici');
    $this->actingAs($admin)->get('/yonetim/siparisler/'.$order->id)->assertOk()->assertSee('Gazimağusa')->assertSee('Kargoya verildi, müşteriye bildir');
    $this->post('/yonetim/siparisler/'.$order->id.'/kargo', ['carrier' => 'Aras', 'tracking_number' => 'TR123'])->assertSessionHas('status');
    $this->post('/yonetim/siparisler/'.$order->id.'/kargo', ['carrier' => 'Aras', 'tracking_number' => 'TR124']);
    $sent = collect(Notification::sent($this->user, Transactional::class))->filter(fn ($n) => $n->template === 'order_shipped');
    expect($sent)->toHaveCount(1)->and($order->fresh()->tracking_number)->toBe('TR124');

    $this->actingAs($this->user)->get('/panel/siparislerim')->assertSee('Kargoya verildi')->assertSee('TR124');
});

it('dijital ürün: cayma onayı zorunlu; ödeme sonrası panelden imzalı bağlantıyla indirilir, PDF filigranlanır', function () use ($base) {
    Storage::fake('local');
    Storage::disk('local')->put('products/test.pdf', Barryvdh\DomPDF\Facade\Pdf::loadHTML('<p>Merhaba</p>')->output());
    $this->actingAs($this->user);
    $digital = Product::factory()->create(['title' => 'Rehber']);
    shopCart($this->user, [[$digital, 1]]);

    $this->post('/odeme', $base)->assertSessionHasErrors('digital_consent');
    $this->post('/odeme', $base + ['digital_consent' => '1'])->assertRedirect();
    $order = Order::latest('id')->first();
    expect($order->shipping_total)->toBe(0)->and($order->shipping)->toBeNull()
        ->and(App\Models\Consent::where('type', 'digital_content')->where('version', 'order:'.$order->number)->exists())->toBeTrue();

    $this->get('/panel/dosyalarim')->assertOk()->assertDontSee('Rehber'); // henüz ödenmedi
    shopPay($this, $order);
    $this->get('/panel/dosyalarim')->assertOk()->assertSee('Rehber')->assertSee('İndir');

    $this->get('/panel/dosyalarim/'.$digital->id.'/indir')->assertForbidden(); // imzasız
    $signed = URL::temporarySignedRoute('panel.downloads.file', now()->addMinutes(15), ['product' => $digital->id]);
    $res = $this->get($signed)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($res->getContent())->toStartWith('%PDF')->not->toBe(Storage::disk('local')->get('products/test.pdf'));

    $other = User::factory()->create()->assignRole('ogrenci');
    $this->actingAs($other)->get($signed)->assertNotFound();
    $this->get('/magaza/'.$digital->slug)->assertSee('Sepete ekle');
    $this->actingAs($this->user)->get('/magaza/'.$digital->slug)->assertSee('Bu ürüne sahipsiniz');
});

it('eğitmenli üründe pay kargo hariç ürün tutarından hesaplanır', function () use ($base) {
    $teacher = User::factory()->create()->assignRole('egitmen');
    $this->actingAs($this->user);
    $phys = Product::factory()->physical(5)->create(['price' => 100000, 'instructor_id' => $teacher->id]);
    shopCart($this->user, [[$phys, 1]]);
    $this->post('/odeme', $base + shopShipping('tr'));
    $order = Order::latest('id')->first();
    shopPay($this, $order);

    expect($order->fresh()->total)->toBe(115000)
        ->and((int) Earning::where('party', 'instructor')->sum('amount'))->toBe(70000)
        ->and((int) Earning::sum('amount'))->toBe(100000);
});

it('yönetim: ürün ekler (dosya özel diske), fizikselde stok zorunlu, satılmış ürün silinmez', function () {
    Storage::fake('local');
    Storage::fake('public_uploads');
    $admin = User::factory()->create()->assignRole('yonetici');
    $this->actingAs($this->user)->get('/yonetim/urunler')->assertForbidden();
    $this->actingAs($admin)->get('/yonetim/urunler')->assertOk();

    $this->post('/yonetim/urunler', ['title' => 'Kristal', 'type' => 'physical', 'price' => '650', 'is_published' => '1'])->assertSessionHasErrors('stock');
    $this->post('/yonetim/urunler', ['title' => 'Yeni E-kitap', 'type' => 'digital', 'is_book' => '1', 'price' => '199,90', 'is_published' => '1',
        'file' => UploadedFile::fake()->create('Yeni Kitap.pdf', 200, 'application/pdf')])->assertSessionHasNoErrors();
    $p = Product::where('slug', 'yeni-e-kitap')->first();
    expect($p->price)->toBe(19990)->and($p->is_book)->toBeTrue()->and($p->file_name)->toBe('yeni-kitap.pdf')->and($p->isSellable())->toBeTrue();
    Storage::disk('local')->assertExists($p->file_path);
    expect(str_starts_with($p->file_path, 'products/'))->toBeTrue();

    $this->put('/yonetim/urunler/'.$p->id, ['title' => 'Yeni E-kitap', 'type' => 'digital', 'price' => '100', 'compare_price' => '90', 'is_published' => '1'])->assertSessionHasErrors('compare_price');

    $order = Order::factory()->create(['user_id' => $this->user->id, 'status' => OrderStatus::Paid]);
    $order->items()->create(['purchasable_type' => 'product', 'purchasable_id' => $p->id, 'title' => 'x', 'unit_price' => 1, 'total' => 1]);
    $this->delete('/yonetim/urunler/'.$p->id);
    expect($p->fresh())->not->toBeNull()->is_published->toBeFalse();
});

it('yönetim: kargo ücretleri ayarlardan kaydedilir', function () {
    $admin = User::factory()->create()->assignRole('yonetici');
    $this->actingAs($admin)->get('/yonetim/ayarlar')->assertOk()->assertSee('Ücretsiz kargo eşiği');
    $form = ['site' => ['name' => 'Morfik Portal'], 'company' => ['title' => 'Morfik'], 'payment' => ['bank_transfer_expiry_days' => 3],
        'appointments' => ['cancel_hours' => 24, 'reminder_hours' => 24, 'link_visible_minutes' => 15, 'min_lead_hours' => 2],
        'shipping' => ['kktc' => ['fee' => '75', 'free_over' => '1.000'], 'tr' => ['fee' => '120,50', 'free_over' => '']]];
    $this->put('/yonetim/ayarlar', $form)->assertSessionHasNoErrors();

    expect(setting('shipping.kktc'))->toBe(['fee' => 7500, 'free_over' => 100000])->and(setting('shipping.tr'))->toBe(['fee' => 12050, 'free_over' => 0]);
});
