<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubscriptionPeriod;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Abonelik planları ve aboneler (yalnız yönetici; rota grubunda role süzgeci + burada ek denetim). */
class PlanController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);

        return view('admin.plans.index', [
            'plans' => SubscriptionPlan::withCount(['courses'])->orderBy('sort_order')->get(),
            'courses' => Course::whereIn('type', \App\Enums\CourseType::curriculumValues())->orderBy('title')->pluck('title', 'id')->all(),
            'subscribers' => Subscription::with(['user', 'plan'])->orderByDesc('ends_at')->limit(50)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->adminOnly($request);
        $data = $this->data($request);
        $plan = SubscriptionPlan::create($data['plan'] + ['slug' => $this->slug($data['plan']['name'])]);
        $plan->courses()->sync($data['courses']);

        return back()->with('status', __('Plan eklendi.'));
    }

    public function update(Request $request, SubscriptionPlan $plan)
    {
        $this->adminOnly($request);
        $data = $this->data($request);
        $plan->update($data['plan']);
        $plan->courses()->sync($data['courses']);

        return back()->with('status', __('Kaydedildi.'));
    }

    public function destroy(Request $request, SubscriptionPlan $plan)
    {
        $this->adminOnly($request);
        if ($plan->hasMany(Subscription::class)->exists()) {
            $plan->update(['is_active' => false]);

            return back()->with('status', __('Planın aboneleri olduğu için pasife alındı.'));
        }
        $plan->delete();

        return back()->with('status', __('Plan silindi.'));
    }

    /** Abonelik süresi uzat (gün) veya iptal et. */
    public function adjust(Request $request, Subscription $subscription)
    {
        $this->adminOnly($request);

        if ($request->input('islem') === 'iptal') {
            $subscription->update(['status' => 'cancelled', 'cancelled_at' => now(), 'ends_at' => now()]);

            return back()->with('status', __('Abonelik sonlandırıldı.'));
        }
        $days = (int) $request->validate(['gun' => ['required', 'integer', 'between:1,3650']])['gun'];
        $subscription->update(['ends_at' => $subscription->ends_at->copy()->addDays($days), 'status' => 'active']);

        return back()->with('status', __(':n gün eklendi.', ['n' => $days]));
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }

    private function data(Request $request): array
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:150'], 'description' => ['nullable', 'string', 'max:2000'],
            'period' => ['required', Rule::enum(SubscriptionPeriod::class)], 'price' => ['required', 'string', 'max:20'],
            'sort_order' => ['nullable', 'integer', 'min:0'], 'features' => ['nullable', 'string', 'max:2000'], 'member_discount' => ['nullable', 'integer', 'between:0,90'], 'courses' => ['nullable', 'array'], 'courses.*' => ['integer', 'exists:courses,id'],
        ], [], ['name' => 'plan adı', 'price' => 'fiyat']);

        return ['plan' => [
            'name' => $v['name'], 'description' => $v['description'] ?? null, 'period' => $v['period'], 'price' => Money::parse($v['price']),
            'features' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($v['features'] ?? ''))))) ?: null,
            'member_discount' => (int) ($v['member_discount'] ?? 0),
            'includes_all_courses' => $request->boolean('includes_all_courses'), 'is_active' => $request->boolean('is_active'), 'sort_order' => (int) ($v['sort_order'] ?? 0),
        ], 'courses' => $v['courses'] ?? []];
    }

    private function slug(string $name): string
    {
        $base = Str::slug($name, '-', 'tr') ?: 'plan';
        $slug = $base;
        for ($i = 2; SubscriptionPlan::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
