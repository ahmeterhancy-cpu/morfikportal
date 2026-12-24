<?php

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Course;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Sales\SalesStats;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-15 12:00'));
    $this->seed(DatabaseSeeder::class);
    $this->admin = User::where('email', 'yonetici@demo.test')->first();
    $this->teacher = User::where('email', 'egitmen@demo.test')->first();
    $this->student = User::where('email', 'ogrenci@demo.test')->first();
});

// ---------- Siparişler ----------
it('sipariş listesi: durum sekmesi sayaçları, KPI, dönem ve ürün türü süzgeci', function () {
    $this->actingAs($this->admin);
    $this->get('/yonetim/siparisler')->assertOk()->assertSee('Onay bekleyen havale')->assertSee('Kargo bekleyen')->assertSee('MP-1006');

    // Son 7 gün: MP-1003 (3 gün önce) var, MP-1001 (20 gün önce oluşturuldu) yok
    Order::where('number', 'MP-1001')->update(['created_at' => now()->subDays(20)]);
    Order::where('number', 'MP-1003')->update(['created_at' => now()->subDays(3)]);
    $this->get('/yonetim/siparisler?donem=7gun')->assertSee('MP-1003')->assertDontSee('MP-1001');

    $this->get('/yonetim/siparisler?tur=consulting_package')->assertSee('MP-1004')->assertDontSee('MP-1006');
    $this->get('/yonetim/siparisler?durum=pending&yontem=bank_transfer')->assertSee('MP-1002')->assertSee('Onayla');
});

it('sipariş dışa aktarma: CSV ürünleri içerir, Excel dosyası iner; yalnız yönetici', function () {
    $this->actingAs($this->teacher)->get('/yonetim/siparisler/disa-aktar')->assertForbidden();
    $this->actingAs($this->admin);

    $csv = $this->get('/yonetim/siparisler/disa-aktar?tur=consulting_package')->assertOk()->streamedContent();
    expect($csv)->toContain('MP-1004')->not->toContain('MP-1001');

    $res = $this->get('/yonetim/siparisler/disa-aktar?format=xlsx');
    $res->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    expect(substr($res->streamedContent(), 0, 2))->toBe('PK');
});

it('sipariş detayı: teslim edilenler, yönetici notu, fatura no ve işlem geçmişi', function () {
    $this->actingAs($this->admin);
    $order = Order::where('number', 'MP-1001')->first();

    $this->get('/yonetim/siparisler/'.$order->id)->assertOk()->assertSee('Teslim edilenler')->assertSee('eğitim erişimi')->assertSee('İade et');

    $this->post('/yonetim/siparisler/'.$order->id.'/not', ['admin_note' => 'Telefonla arandı'])->assertSessionHas('status');
    $this->post('/yonetim/siparisler/'.$order->id.'/fatura', ['number' => 'FTR-2026-1', 'issued_at' => '2026-11-15'])->assertSessionHas('status');
    $this->post('/yonetim/siparisler/'.$order->id.'/fatura', ['number' => 'X'])->assertSessionHasErrors('issued_at');

    expect($order->fresh()->admin_note)->toBe('Telefonla arandı')->and($order->invoices()->first()->number)->toBe('FTR-2026-1');
    $this->get('/yonetim/siparisler/'.$order->id)->assertSee('Telefonla arandı')->assertSee('FTR-2026-1')->assertSee('İşlem geçmişi')->assertSee('Fatura bilgisi güncellendi');

    $this->actingAs($this->teacher)->post('/yonetim/siparisler/'.$order->id.'/not', ['admin_note' => 'x'])->assertForbidden();
});

it('iade nedeni ve yapan kişi kaydedilir; havale onayı ve iptal geçmişe yazılır', function () {
    $this->actingAs($this->admin);
    $paid = Order::where('number', 'MP-1001')->first();
    $this->post('/yonetim/siparisler/'.$paid->id.'/iade', ['reason' => 'Müşteri talebi'])->assertSessionHas('status');
    $paid->refresh();
    expect($paid->status)->toBe(OrderStatus::Refunded)->and($paid->refund_reason)->toBe('Müşteri talebi')
        ->and($paid->refunded_by)->toBe($this->admin->id)->and($paid->refunded_at)->not->toBeNull();
    $this->get('/yonetim/siparisler/'.$paid->id)->assertSee('Müşteri talebi');

    $transfer = Order::where('number', 'MP-1002')->first();
    $this->post('/yonetim/siparisler/'.$transfer->id.'/onayla');
    expect(OrderEvent::where('order_id', $transfer->id)->where('action', 'approved')->exists())->toBeTrue();

    $pending = Order::factory()->create(['user_id' => $this->student->id]);
    $this->post('/yonetim/siparisler/'.$pending->id.'/iptal')->assertSessionHas('status');
    expect($pending->fresh()->status)->toBe(OrderStatus::Cancelled)->and(OrderEvent::where('order_id', $pending->id)->where('action', 'cancelled')->exists())->toBeTrue();
});

it('sipariş özeti PDF yöneticiye ve sipariş sahibine iner', function () {
    $order = Order::where('number', 'MP-1001')->first();
    $this->actingAs($this->admin)->get('/yonetim/siparisler/'.$order->id.'/ozet.pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->actingAs($this->student)->get('/panel/siparislerim/MP-1001/ozet.pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->actingAs(User::factory()->create())->get('/panel/siparislerim/MP-1001/ozet.pdf')->assertNotFound();
});

// ---------- Öğrenci: Siparişlerim ----------
it('öğrenci sipariş ayrıntısını görür, bekleyen siparişini iptal eder; ödenmişi iptal edemez; başkasınınki 404', function () {
    $this->actingAs($this->student);
    $this->get('/panel/siparislerim')->assertOk()->assertSee('MP-1001')->assertSee('Ayrıntı');
    $this->get('/panel/siparislerim?durum=pending')->assertSee('MP-1002')->assertDontSee('MP-1001');
    $this->get('/panel/siparislerim/MP-1002')->assertOk()->assertSee('Havale/EFT ödemeniz bekleniyor')->assertSee('Siparişi iptal et');

    $this->post('/panel/siparislerim/MP-1002/iptal')->assertRedirect('/panel/siparislerim/MP-1002');
    expect(Order::where('number', 'MP-1002')->first()->status)->toBe(OrderStatus::Cancelled);

    $this->post('/panel/siparislerim/MP-1001/iptal')->assertSessionHas('error');
    expect(Order::where('number', 'MP-1001')->first()->status)->toBe(OrderStatus::Paid);

    $this->actingAs(User::factory()->create())->get('/panel/siparislerim/MP-1001')->assertNotFound();
});

// ---------- Kuponlar ----------
it('kupon listesi durum sekmeleri ve istatistik; ayrı form ekranı; aç/kapa ve kopyala', function () {
    $this->actingAs($this->admin);
    Coupon::create(['code' => 'ESKI20', 'type' => 'percent', 'value' => 20, 'scope' => 'all', 'expires_at' => now()->subDay(), 'is_active' => true]);
    $live = Coupon::create(['code' => 'CANLI50', 'type' => 'fixed', 'value' => 5000, 'scope' => 'all', 'is_active' => true, 'note' => 'Bülten kampanyası']);

    $this->get('/yonetim/kuponlar')->assertOk()->assertSee('Süresi dolan')->assertSee('CANLI50')->assertSee('Bülten kampanyası');
    $this->get('/yonetim/kuponlar?durum=suresi-dolan')->assertSee('ESKI20')->assertDontSee('CANLI50');
    $this->get('/yonetim/kuponlar?q=canli')->assertSee('CANLI50')->assertDontSee('ESKI20');
    $this->get('/yonetim/kuponlar/yeni')->assertOk()->assertSee('Kuponu oluştur');

    $this->post('/yonetim/kuponlar/'.$live->id.'/durum');
    expect($live->fresh()->is_active)->toBeFalse();

    $this->post('/yonetim/kuponlar/'.$live->id.'/kopyala')->assertRedirect();
    $copy = Coupon::where('code', 'like', 'CANLI50-%')->first();
    expect($copy)->not->toBeNull()->and($copy->is_active)->toBeFalse()->and($copy->value)->toBe(5000)->and($copy->used_count)->toBe(0);
});

it('kupon doğrulama: yüzde 1–100, kapsam seçimi zorunlu, kod büyük harfe çevrilir', function () {
    $this->actingAs($this->admin);
    $base = ['code' => 'yeni15', 'type' => 'percent', 'value' => '15', 'scope' => 'all', 'is_active' => '1'];

    $this->post('/yonetim/kuponlar', ['value' => '150'] + $base)->assertSessionHasErrors('value');
    $this->post('/yonetim/kuponlar', ['type' => 'fixed', 'value' => '0'] + $base)->assertSessionHasErrors('value');
    $this->post('/yonetim/kuponlar', ['scope' => 'course'] + $base)->assertSessionHasErrors('scope_ids');
    $this->post('/yonetim/kuponlar', ['note' => 'Yılbaşı'] + $base)->assertSessionHasNoErrors();
    expect(Coupon::where('code', 'YENI15')->first()->note)->toBe('Yılbaşı');
});

it('kupon ayrıntısı: kullanım geçmişi, ciro ve CSV', function () {
    $this->actingAs($this->admin);
    $coupon = Coupon::create(['code' => 'GECMIS', 'type' => 'percent', 'value' => 10, 'scope' => 'all', 'is_active' => true, 'used_count' => 1]);
    $order = Order::factory()->paid()->create(['user_id' => $this->student->id, 'coupon_id' => $coupon->id, 'coupon_code' => 'GECMIS', 'discount_total' => 10000, 'total' => 90000]);
    CouponRedemption::create(['coupon_id' => $coupon->id, 'user_id' => $this->student->id, 'order_id' => $order->id, 'amount' => 10000]);

    $this->get('/yonetim/kuponlar/'.$coupon->id)->assertOk()->assertSee('Kullanım geçmişi')->assertSee($order->number)->assertSee('₺900');
    $csv = $this->get('/yonetim/kuponlar/'.$coupon->id.'/kullanimlar')->assertOk()->streamedContent();
    expect($csv)->toContain($order->number);
    expect($this->get('/yonetim/kuponlar/disa-aktar')->assertOk()->streamedContent())->toContain('GECMIS');

    $this->delete('/yonetim/kuponlar/'.$coupon->id);
    expect(Coupon::find($coupon->id)->is_active)->toBeFalse();
});

// ---------- Abonelik ----------
it('abonelik planları ekranı istatistik ve plan kartları; plan formu ayrı ekranda', function () {
    $this->actingAs($this->admin);
    $plan = SubscriptionPlan::first();
    $this->get('/yonetim/abonelikler')->assertOk()->assertSee('Aktif abone')->assertSee($plan->name)->assertSee('Elle abonelik ver');
    $this->get('/yonetim/abonelikler/yeni')->assertOk()->assertSee('Planı ekle');
    $this->get('/yonetim/abonelikler/'.$plan->id.'/duzenle')->assertOk()->assertSee($plan->name);
    $this->actingAs($this->teacher)->get('/yonetim/abonelikler/aboneler')->assertForbidden();
});

it('aboneler: sekmeler, arama, ay ile uzatma, elle abonelik verme ve dışa aktarma', function () {
    $this->actingAs($this->admin);
    $plan = SubscriptionPlan::factory()->create(['name' => 'Deneme Planı', 'period' => 'monthly']);
    $other = User::factory()->create(['name' => 'Zeynep Abone', 'email' => 'zeynep@example.test']);
    $soon = Subscription::create(['user_id' => $other->id, 'subscription_plan_id' => $plan->id, 'starts_at' => now()->subDays(25), 'ends_at' => now()->addDays(5)]);

    $this->get('/yonetim/abonelikler/aboneler')->assertOk()->assertSee('Zeynep Abone');
    $this->get('/yonetim/abonelikler/aboneler?durum=bitiyor')->assertSee('Zeynep Abone');
    $this->get('/yonetim/abonelikler/aboneler?durum=iptal')->assertDontSee('Zeynep Abone');
    $this->get('/yonetim/abonelikler/aboneler?q=zeynep&durum=tumu')->assertSee('Zeynep Abone');

    $this->post('/yonetim/abonelikler/aboneler/'.$soon->id, ['ay' => 3])->assertSessionHas('status');
    expect($soon->fresh()->ends_at->toDateString())->toBe(now()->addDays(5)->addMonthsNoOverflow(3)->toDateString());

    // Elle abonelik: yoksa bugünden, varsa mevcut bitişe eklenir
    $this->post('/yonetim/abonelikler/abone-ver', ['email' => $this->student->email, 'subscription_plan_id' => $plan->id, 'gun' => 10])->assertSessionHas('status');
    $granted = Subscription::where('user_id', $this->student->id)->where('subscription_plan_id', $plan->id)->first();
    expect($granted->order_id)->toBeNull()->and((int) round(now()->diffInDays($granted->ends_at)))->toBe(10);
    $this->post('/yonetim/abonelikler/abone-ver', ['email' => $this->student->email, 'subscription_plan_id' => $plan->id]);
    $last = Subscription::where('user_id', $this->student->id)->where('subscription_plan_id', $plan->id)->latest('id')->first();
    expect($last->starts_at->toDateString())->toBe($granted->ends_at->toDateString());
    $this->post('/yonetim/abonelikler/abone-ver', ['email' => 'yok@example.test', 'subscription_plan_id' => $plan->id])->assertSessionHasErrors('email');

    $csv = $this->get('/yonetim/abonelikler/aboneler/disa-aktar?durum=tumu')->assertOk()->streamedContent();
    expect($csv)->toContain('zeynep@example.test')->toContain('Elle verildi');
});

it('öğrenci aboneliği iptal eder ve iptalden vazgeçer', function () {
    $plan = SubscriptionPlan::factory()->create(['name' => 'Altın', 'features' => ['Aylık Zoom']]);
    $sub = Subscription::create(['user_id' => $this->student->id, 'subscription_plan_id' => $plan->id, 'starts_at' => now(), 'ends_at' => now()->addDays(40)]);
    $this->actingAs($this->student);

    $this->post('/panel/abonelik/'.$sub->id.'/iptal');
    $this->get('/panel/abonelik')->assertSee('Yenilenmeyecek')->assertSee('İptalden vazgeç')->assertSee('Aylık Zoom');
    $this->post('/panel/abonelik/'.$sub->id.'/devam')->assertSessionHas('status');
    expect($sub->fresh()->cancelled_at)->toBeNull();

    $this->actingAs(User::factory()->create())->post('/panel/abonelik/'.$sub->id.'/devam')->assertNotFound();
});

// ---------- Raporlar ----------
it('rapor hesapları: kupon indirimi kalemlere orantılı dağılır, kargo ayrı satır', function () {
    $order = Order::factory()->paid()->create(['user_id' => $this->student->id, 'subtotal' => 30000, 'discount_total' => 3000, 'shipping_total' => 1500, 'total' => 28500]);
    $course = Course::first();
    OrderItem::create(['order_id' => $order->id, 'purchasable_type' => 'course', 'purchasable_id' => $course->id, 'title' => 'A', 'unit_price' => 20000, 'quantity' => 1, 'total' => 20000]);
    OrderItem::create(['order_id' => $order->id, 'purchasable_type' => 'product', 'purchasable_id' => 1, 'title' => 'B', 'unit_price' => 10000, 'quantity' => 1, 'total' => 10000]);

    $lines = app(SalesStats::class)->lines(now()->startOfDay(), now()->endOfDay())->where('paid_at', '>=', now()->startOfDay());
    $mine = $lines->filter(fn ($l) => in_array($l->title, ['A', 'B', __('Kargo ücreti')], true));
    expect($mine->firstWhere('title', 'A')->amount)->toBe(18000)
        ->and($mine->firstWhere('title', 'B')->amount)->toBe(9000)
        ->and($mine->firstWhere('type', 'shipping')->amount)->toBe(1500)
        ->and($mine->sum('amount'))->toBe(28500);
});

it('raporlar: hazır dönem, karşılaştırma, grafikler; Excel ve CSV iner', function () {
    $this->actingAs($this->admin);
    $this->get('/yonetim/raporlar?donem=ay')->assertOk()->assertSee('Günlük ciro')->assertSee('Ürün türüne göre')->assertSee('Satış hunisi')->assertSee('Eğitim tamamlama')->assertSee('<svg', false);
    $this->get('/yonetim/raporlar?donem=yil')->assertOk()->assertSee('Aylık ciro');

    $x = $this->get('/yonetim/raporlar/disa-aktar?donem=yil');
    $x->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $csv = $this->get('/yonetim/raporlar/disa-aktar?donem=yil&format=csv')->assertOk()->streamedContent();
    expect($csv)->toContain('En çok satanlar')->toContain('Ciro (TL)');

    $this->actingAs($this->teacher)->get('/yonetim/raporlar/disa-aktar')->assertForbidden();
});

// ---------- Gösterge paneli ----------
it('gösterge paneli: bu ay ciro, bekleyen işler ve son 6 ay grafiği yalnız yöneticide', function () {
    $this->actingAs($this->admin)->get('/yonetim')->assertOk()
        ->assertSee('Bu ay ciro')->assertSee('Bekleyen işler')->assertSee('Son 6 ay satış')->assertSee('Aktif abonelik');
    $this->actingAs($this->teacher)->get('/yonetim')->assertOk()->assertDontSee('Son 6 ay satış')->assertDontSee('Bu ay ciro');
});

it('yeni satış ekranları temel erişilebilirlik kurallarını sağlar (etiket, yinelenen id, adsız düğme)', function () {
    $coupon = Coupon::create(['code' => 'ERISIM', 'type' => 'percent', 'value' => 10, 'scope' => 'all', 'is_active' => true]);
    $plan = SubscriptionPlan::first();
    $order = Order::where('number', 'MP-1001')->first();
    $check = function (string $html, string $url) {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html);
        $xp = new DOMXPath($dom);
        $v = [];
        $ids = [];
        foreach ($xp->query('//*[@id]') as $el) {
            $id = $el->getAttribute('id');
            isset($ids[$id]) ? $v[] = "yinelenen id: {$id}" : $ids[$id] = true;
        }
        $for = collect(iterator_to_array($xp->query('//label[@for]')))->map(fn ($l) => $l->getAttribute('for'))->all();
        foreach ($xp->query('//input[not(@type="hidden" or @type="submit" or @type="button")]|//select|//textarea') as $el) {
            if (! ($el->getAttribute('aria-label') || ($el->getAttribute('id') && in_array($el->getAttribute('id'), $for, true)) || $xp->query('ancestor::label', $el)->length > 0)) {
                $v[] = 'etiketsiz alan: '.$el->getAttribute('name');
            }
        }
        foreach ($xp->query('//a[@href]|//button') as $el) {
            if (trim($el->textContent) === '' && ! $el->getAttribute('aria-label') && ! $el->getAttribute('title') && $xp->query('.//img[@alt!=""]', $el)->length === 0) {
                $v[] = 'adsız '.$el->nodeName.': '.$el->getAttribute('class');
            }
        }
        expect($v)->toBe([], $url);
    };

    $this->actingAs($this->admin);
    foreach (['/yonetim/siparisler/'.$order->id, '/yonetim/kuponlar/yeni', '/yonetim/kuponlar/'.$coupon->id, '/yonetim/abonelikler', '/yonetim/abonelikler/yeni', '/yonetim/abonelikler/'.$plan->id.'/duzenle', '/yonetim/abonelikler/aboneler?durum=tumu', '/yonetim/raporlar'] as $url) {
        $check($this->get($url)->assertOk()->getContent(), $url);
    }
    $this->actingAs($this->student);
    foreach (['/panel/siparislerim/MP-1001', '/panel/siparislerim/MP-1002'] as $url) {
        $html = $this->get($url)->assertOk()->getContent();
        $check($html, $url);
        expect(substr_count($html, '<h1'))->toBe(1);
    }
});
