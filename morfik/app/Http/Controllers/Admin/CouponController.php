<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sales\CouponRequest;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Course;
use App\Models\Order;
use App\Services\Sales\CouponState;
use App\Services\Sales\SpreadsheetExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Kuponlar (yalnız yönetici): liste + durum sekmeleri, ayrı form ekranı, kullanım geçmişi ve istatistik. */
class CouponController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);
        $tab = (string) $request->query('durum', '');
        $q = trim((string) $request->query('q', ''));

        $all = Coupon::orderByDesc('is_active')->orderByDesc('id')->get();
        $states = $all->mapWithKeys(fn ($c) => [$c->id => CouponState::of($c)]);
        $counts = ['' => $all->count()] + collect(CouponState::labels())->map(fn ($l, $k) => $states->filter(fn ($s) => $s === $k)->count())->all();

        $coupons = $all->filter(fn ($c) => ($tab === '' || $states[$c->id] === $tab) && ($q === '' || str_contains($c->code, mb_strtoupper($q, 'UTF-8')) || str_contains(mb_strtolower((string) $c->note), mb_strtolower($q))));
        $paid = Order::where('status', OrderStatus::Paid->value)->whereNotNull('coupon_id');

        return view('admin.coupons.index', [
            'coupons' => $coupons, 'states' => $states, 'counts' => $counts, 'tab' => $tab, 'q' => $q,
            'revenue' => Order::where('status', OrderStatus::Paid->value)->whereNotNull('coupon_id')->selectRaw('coupon_id, sum(total) as t, sum(discount_total) as d, count(*) as c')->groupBy('coupon_id')->get()->keyBy('coupon_id'),
            'stats' => ['active' => $counts[CouponState::ACTIVE] ?? 0, 'uses' => (int) (clone $paid)->count(), 'discount' => (int) (clone $paid)->sum('discount_total'), 'revenue' => (int) (clone $paid)->sum('total')],
            'scopeNames' => $this->scopeNames($coupons),
        ]);
    }

    public function create(Request $request)
    {
        $this->adminOnly($request);
        $source = $request->query('kaynak') ? Coupon::find($request->query('kaynak')) : null;

        return view('admin.coupons.form', $this->formData() + ['c' => null, 'copy' => $source]);
    }

    public function show(Request $request, Coupon $coupon)
    {
        $this->adminOnly($request);
        $paid = Order::where('coupon_id', $coupon->id)->where('status', OrderStatus::Paid->value);

        return view('admin.coupons.form', $this->formData() + [
            'c' => $coupon, 'copy' => null, 'state' => CouponState::of($coupon),
            'stats' => ['uses' => (clone $paid)->count(), 'discount' => (int) (clone $paid)->sum('discount_total'), 'revenue' => (int) (clone $paid)->sum('total'), 'users' => (clone $paid)->distinct('user_id')->count('user_id')],
            'redemptions' => CouponRedemption::with(['user', 'order'])->where('coupon_id', $coupon->id)->latest('id')->paginate(20),
        ]);
    }

    public function store(CouponRequest $request)
    {
        $coupon = Coupon::create($request->couponData());

        return redirect()->route('admin.coupons.show', $coupon)->with('status', __(':c kuponu oluşturuldu.', ['c' => $coupon->code]));
    }

    public function update(CouponRequest $request, Coupon $coupon)
    {
        $coupon->update($request->couponData());

        return back()->with('status', __('Kaydedildi.'));
    }

    public function toggle(Request $request, Coupon $coupon)
    {
        $this->adminOnly($request);
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back()->with('status', $coupon->is_active ? __(':c etkinleştirildi.', ['c' => $coupon->code]) : __(':c pasife alındı.', ['c' => $coupon->code]));
    }

    /** Aynı ayarlarla yeni kupon (yeni kod, kullanım sıfır, pasif başlar). */
    public function duplicate(Request $request, Coupon $coupon)
    {
        $this->adminOnly($request);
        $base = Str::limit($coupon->code, 32, '');
        do {
            $code = $base.'-'.Str::upper(Str::random(4));
        } while (Coupon::where('code', $code)->exists());
        $copy = $coupon->replicate(['used_count']);
        $copy->fill(['code' => $code, 'used_count' => 0, 'is_active' => false])->save();

        return redirect()->route('admin.coupons.show', $copy)->with('status', __('Kopya oluşturuldu (pasif). Kodu ve tarihleri kontrol edip etkinleştirin.'));
    }

    /** Kullanılmış kupon silinmez (sipariş geçmişi), pasife alınır. */
    public function destroy(Request $request, Coupon $coupon)
    {
        $this->adminOnly($request);
        if ($coupon->used_count > 0 || $coupon->redemptions()->exists()) {
            $coupon->update(['is_active' => false]);

            return back()->with('status', __('Kupon kullanılmış olduğu için pasife alındı.'));
        }
        $coupon->delete();

        return redirect()->route('admin.coupons.index')->with('status', __('Kupon silindi.'));
    }

    public function export(Request $request, SpreadsheetExporter $exporter)
    {
        $this->adminOnly($request);
        $coupons = Coupon::orderBy('code')->get();
        $names = $this->scopeNames($coupons);
        $rows = [['Kod', 'Tür', 'Değer', 'Kapsam', 'En az sepet (TL)', 'Kullanım', 'Toplam limit', 'Kişi başı limit', 'Başlangıç', 'Bitiş', 'Durum', 'Not']];
        foreach ($coupons as $c) {
            $rows[] = [$c->code, $c->type->label(), $c->type->value === 'percent' ? '%'.$c->value : $c->value / 100, $names[$c->id] ?? $c->scope->label(), $c->min_amount / 100, $c->used_count, $c->max_uses, $c->max_uses_per_user, $c->starts_at?->format('d.m.Y H:i'), $c->expires_at?->format('d.m.Y H:i'), CouponState::labels()[CouponState::of($c)], $c->note];
        }

        return $exporter->download('kuponlar-'.now()->format('Y-m-d'), ['Kuponlar' => $rows], $request->query('format') === 'xlsx' ? 'xlsx' : 'csv');
    }

    public function redemptions(Request $request, Coupon $coupon, SpreadsheetExporter $exporter)
    {
        $this->adminOnly($request);
        $rows = [['Tarih', 'Sipariş', 'Müşteri', 'E-posta', 'İndirim (TL)', 'Sipariş tutarı (TL)', 'Sipariş durumu']];
        foreach (CouponRedemption::with(['user', 'order'])->where('coupon_id', $coupon->id)->latest('id')->get() as $r) {
            $rows[] = [$r->created_at->format('d.m.Y H:i'), $r->order?->number, $r->user?->name, $r->user?->email, $r->amount / 100, ($r->order?->total ?? 0) / 100, $r->order?->status->label()];
        }

        return $exporter->download('kupon-'.$coupon->code.'-kullanimlar', ['Kullanımlar' => $rows], $request->query('format') === 'xlsx' ? 'xlsx' : 'csv');
    }

    private function formData(): array
    {
        return [
            'courses' => Course::orderBy('title')->pluck('title', 'id')->all(),
            'categories' => Category::orderBy('name')->pluck('name', 'id')->all(),
        ];
    }

    /** @return array<int, string> kupon id => "Kurs A, Kurs B +2" */
    private function scopeNames($coupons): array
    {
        $ids = $coupons->where('scope.value', 'course')->pluck('scope_ids')->flatten()->filter()->unique();
        $catIds = $coupons->where('scope.value', 'category')->pluck('scope_ids')->flatten()->filter()->unique();
        $courses = $ids->isEmpty() ? collect() : Course::withTrashed()->whereIn('id', $ids)->pluck('title', 'id');
        $cats = $catIds->isEmpty() ? collect() : Category::whereIn('id', $catIds)->pluck('name', 'id');

        return $coupons->mapWithKeys(function ($c) use ($courses, $cats) {
            if ($c->scope->value === 'all') {
                return [$c->id => $c->scope->label()];
            }
            $names = collect($c->scope_ids ?? [])->map(fn ($id) => ($c->scope->value === 'course' ? $courses : $cats)[$id] ?? null)->filter();

            return [$c->id => $names->isEmpty() ? $c->scope->label() : $names->take(2)->implode(', ').($names->count() > 2 ? ' +'.($names->count() - 2) : '')];
        })->all();
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
