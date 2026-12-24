<?php

namespace App\Http\Requests\Admin\Sales;

use App\Enums\CouponScope;
use App\Enums\CouponType;
use App\Support\Money;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('yonetici');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['code' => mb_strtoupper(trim((string) $this->input('code')), 'UTF-8')]);
    }

    public function rules(): array
    {
        $coupon = $this->route('coupon');
        $percent = $this->input('type') === CouponType::Percent->value;

        return [
            'code' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['required', 'string', 'max:20', function (string $attr, mixed $v, Closure $fail) use ($percent) {
                $n = $percent ? (int) preg_replace('/\D/', '', (string) $v) : Money::parse((string) $v);
                if ($percent && ($n < 1 || $n > 100)) {
                    $fail(__('Yüzde değeri 1 ile 100 arasında olmalı.'));
                } elseif (! $percent && $n < 1) {
                    $fail(__('Tutar sıfırdan büyük olmalı.'));
                }
            }],
            'scope' => ['required', Rule::enum(CouponScope::class)],
            'scope_ids' => [Rule::requiredIf(fn () => $this->input('scope') !== CouponScope::All->value), 'array'],
            'scope_ids.*' => ['integer', $this->input('scope') === CouponScope::Category->value ? 'exists:categories,id' : 'exists:courses,id'],
            'min_amount' => ['nullable', 'string', 'max:20'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'max_uses_per_user' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'note' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => __('Kodda yalnız Türkçe karaktersiz harf, rakam, - ve _ kullanın.'),
            'code.unique' => __('Bu kupon kodu zaten var.'),
            'scope_ids.required' => __('Kapsam için en az bir seçim yapın.'),
        ];
    }

    public function attributes(): array
    {
        return ['code' => 'kupon kodu', 'value' => 'değer', 'scope' => 'kapsam', 'min_amount' => 'en az sepet tutarı', 'max_uses' => 'toplam kullanım', 'max_uses_per_user' => 'kişi başı kullanım', 'starts_at' => 'başlangıç', 'expires_at' => 'bitiş', 'note' => 'not'];
    }

    /** Kupon tablosuna yazılacak veri (TL → kuruş). */
    public function couponData(): array
    {
        $v = $this->validated();
        $percent = $v['type'] === CouponType::Percent->value;

        return [
            'code' => $v['code'], 'type' => $v['type'], 'scope' => $v['scope'],
            'value' => $percent ? (int) preg_replace('/\D/', '', $v['value']) : Money::parse($v['value']),
            'scope_ids' => $v['scope'] === CouponScope::All->value ? null : array_values(array_unique(array_map('intval', $v['scope_ids'] ?? []))),
            'min_amount' => filled($v['min_amount'] ?? null) ? Money::parse($v['min_amount']) : 0,
            'max_uses' => $v['max_uses'] ?? null, 'max_uses_per_user' => $v['max_uses_per_user'] ?? null,
            'starts_at' => $v['starts_at'] ?? null, 'expires_at' => $v['expires_at'] ?? null,
            'note' => filled($v['note'] ?? null) ? $v['note'] : null,
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
