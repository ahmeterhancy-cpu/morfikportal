<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CourseType;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sales\PlanRequest;
use App\Models\Course;
use App\Models\OrderItem;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Abonelik planları (yalnız yönetici; rota grubunda role süzgeci + burada ek denetim). Aboneler: SubscriberController. */
class PlanController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);
        $active = fn ($q) => $q->where('status', 'active')->where('ends_at', '>', now());

        $plans = SubscriptionPlan::withCount([
            'courses',
            'subscriptions as active_count' => $active,
            'subscriptions as ending_count' => fn ($q) => $active($q)->where('ends_at', '<=', now()->addDays(7)),
            'subscriptions as total_count',
        ])->orderBy('sort_order')->orderBy('id')->get();

        $revenue = OrderItem::where('purchasable_type', 'subscription_plan')
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Paid->value))
            ->select('purchasable_id', DB::raw('sum(total) as t'), DB::raw('count(*) as c'))->groupBy('purchasable_id')->get()->keyBy('purchasable_id');

        return view('admin.plans.index', [
            'plans' => $plans,
            'revenue' => $revenue,
            'stats' => [
                'active' => Subscription::where('status', 'active')->where('ends_at', '>', now())->count(),
                'ending' => Subscription::where('status', 'active')->whereBetween('ends_at', [now(), now()->addDays(7)])->count(),
                'not_renewing' => Subscription::where('status', 'active')->where('ends_at', '>', now())->whereNotNull('cancelled_at')->count(),
                'revenue30' => (int) OrderItem::where('purchasable_type', 'subscription_plan')->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Paid->value)->where('paid_at', '>=', now()->subDays(30)))->sum('total'),
            ],
            'recent' => Subscription::with(['user', 'plan'])->latest('id')->limit(5)->get(),
        ]);
    }

    public function create(Request $request)
    {
        $this->adminOnly($request);

        return view('admin.plans.form', ['p' => null, 'courses' => $this->courses()]);
    }

    public function edit(Request $request, SubscriptionPlan $plan)
    {
        $this->adminOnly($request);

        return view('admin.plans.form', ['p' => $plan->load('courses'), 'courses' => $this->courses()]);
    }

    public function store(PlanRequest $request)
    {
        $data = $request->planData();
        $plan = SubscriptionPlan::create($data['plan'] + ['slug' => $this->slug($data['plan']['name'])]);
        $plan->courses()->sync($data['courses']);

        return redirect()->route('admin.plans.index')->with('status', __('Plan eklendi.'));
    }

    public function update(PlanRequest $request, SubscriptionPlan $plan)
    {
        $data = $request->planData();
        $plan->update($data['plan']);
        $plan->courses()->sync($data['courses']);

        return back()->with('status', __('Kaydedildi.'));
    }

    public function destroy(Request $request, SubscriptionPlan $plan)
    {
        $this->adminOnly($request);
        if ($plan->subscriptions()->exists()) {
            $plan->update(['is_active' => false]);

            return redirect()->route('admin.plans.index')->with('status', __('Planın aboneleri olduğu için pasife alındı.'));
        }
        $plan->delete();

        return redirect()->route('admin.plans.index')->with('status', __('Plan silindi.'));
    }

    /** Abonelik süresi uzat (gün veya ay) veya sonlandır. */
    public function adjust(Request $request, Subscription $subscription)
    {
        $this->adminOnly($request);

        if ($request->input('islem') === 'iptal') {
            $subscription->update(['status' => 'cancelled', 'cancelled_at' => now(), 'ends_at' => now()]);

            return back()->with('status', __('Abonelik sonlandırıldı.'));
        }
        $v = $request->validate(['gun' => ['required_without:ay', 'nullable', 'integer', 'between:1,3650'], 'ay' => ['required_without:gun', 'nullable', 'integer', 'between:1,60']]);
        $from = $subscription->ends_at->isPast() ? now() : $subscription->ends_at->copy();
        $end = ! empty($v['ay']) ? $from->addMonthsNoOverflow((int) $v['ay']) : $from->addDays((int) $v['gun']);
        $subscription->update(['ends_at' => $end, 'status' => 'active']);

        return back()->with('status', __(':n aboneliği :d tarihine uzatıldı.', ['n' => $subscription->user?->name, 'd' => tr_date($end)]));
    }

    private function courses(): array
    {
        return Course::whereIn('type', CourseType::curriculumValues())->orderBy('title')->pluck('title', 'id')->all();
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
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
