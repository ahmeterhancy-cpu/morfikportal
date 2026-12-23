<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CouponScope;
use App\Enums\CouponType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Course;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);

        return view('admin.coupons.index', [
            'coupons' => Coupon::orderByDesc('id')->get(),
            'courses' => Course::orderBy('title')->pluck('title', 'id')->all(),
            'categories' => Category::orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function store(Request $request)
    {
        $this->adminOnly($request);
        Coupon::create($this->data($request));

        return back()->with('status', __('Kupon eklendi.'));
    }

    public function update(Request $request, Coupon $coupon)
    {
        $this->adminOnly($request);
        $coupon->update($this->data($request, $coupon));

        return back()->with('status', __('Kaydedildi.'));
    }

    /** Kullanılmış kupon silinmez (sipariş geçmişi), pasife alınır. */
    public function destroy(Request $request, Coupon $coupon)
    {
        $this->adminOnly($request);
        if ($coupon->used_count > 0) {
            $coupon->update(['is_active' => false]);

            return back()->with('status', __('Kupon kullanılmış olduğu için pasife alındı.'));
        }
        $coupon->delete();

        return back()->with('status', __('Kupon silindi.'));
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }

    private function data(Request $request, ?Coupon $coupon = null): array
    {
        $type = $request->input('type');
        $v = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['required', 'string', 'max:20'],
            'scope' => ['required', Rule::enum(CouponScope::class)],
            'scope_ids' => ['nullable', 'array'], 'scope_ids.*' => ['integer'],
            'min_amount' => ['nullable', 'string', 'max:20'],
            'max_uses' => ['nullable', 'integer', 'min:1'], 'max_uses_per_user' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'], 'expires_at' => ['nullable', 'date', 'after:starts_at'],
        ], [], ['code' => 'kupon kodu', 'value' => 'değer', 'expires_at' => 'bitiş']);

        $value = $type === 'percent' ? (int) preg_replace('/\D/', '', $v['value']) : Money::parse($v['value']);
        if ($type === 'percent' && ($value < 1 || $value > 100)) {
            abort(422, __('Yüzde değeri 1 ile 100 arasında olmalı.'));
        }

        return [
            'code' => strtoupper($v['code']), 'type' => $v['type'], 'value' => $value, 'scope' => $v['scope'],
            'scope_ids' => $v['scope'] === 'all' ? null : array_map('intval', $v['scope_ids'] ?? []),
            'min_amount' => filled($v['min_amount'] ?? null) ? Money::parse($v['min_amount']) : 0,
            'max_uses' => $v['max_uses'] ?? null, 'max_uses_per_user' => $v['max_uses_per_user'] ?? null,
            'starts_at' => $v['starts_at'] ?? null, 'expires_at' => $v['expires_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
