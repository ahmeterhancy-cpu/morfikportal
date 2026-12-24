<?php

namespace App\Http\Requests\Admin\Sales;

use App\Enums\SubscriptionPeriod;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('yonetici');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'], 'description' => ['nullable', 'string', 'max:2000'],
            'period' => ['required', Rule::enum(SubscriptionPeriod::class)], 'price' => ['required', 'string', 'max:20'],
            'sort_order' => ['nullable', 'integer', 'min:0'], 'features' => ['nullable', 'string', 'max:2000'],
            'member_discount' => ['nullable', 'integer', 'between:0,90'],
            'courses' => ['nullable', 'array'], 'courses.*' => ['integer', 'exists:courses,id'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'plan adı', 'price' => 'fiyat', 'period' => 'dönem', 'member_discount' => 'üye indirimi', 'features' => 'plan maddeleri'];
    }

    /** @return array{plan: array<string, mixed>, courses: list<int>} */
    public function planData(): array
    {
        $v = $this->validated();

        return ['plan' => [
            'name' => $v['name'], 'description' => $v['description'] ?? null, 'period' => $v['period'], 'price' => Money::parse($v['price']),
            'features' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($v['features'] ?? ''))))) ?: null,
            'member_discount' => (int) ($v['member_discount'] ?? 0),
            'includes_all_courses' => $this->boolean('includes_all_courses'), 'is_active' => $this->boolean('is_active'), 'sort_order' => (int) ($v['sort_order'] ?? 0),
        ], 'courses' => array_map('intval', $v['courses'] ?? [])];
    }
}
