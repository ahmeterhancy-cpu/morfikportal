<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Subscriptions\GrantSubscription;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sales\SubscriptionGrantRequest;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Sales\SpreadsheetExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Aboneler (yalnız yönetici): durum sekmeleri, arama, plan süzgeci, uzatma/sonlandırma, elle abonelik, dışa aktarma. */
class SubscriberController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);
        $tab = array_key_exists((string) $request->query('durum'), $this->tabs()) ? (string) $request->query('durum') : 'aktif';

        $counts = [];
        foreach (array_keys($this->tabs()) as $key) {
            $counts[$key] = $this->scope(Subscription::query(), $key)->count();
        }

        return view('admin.plans.subscribers', [
            'subscriptions' => $this->query($request, $tab)->with(['user', 'plan', 'order'])->orderBy('ends_at', $tab === 'aktif' || $tab === 'bitiyor' ? 'asc' : 'desc')->paginate(25)->withQueryString(),
            'tab' => $tab, 'tabs' => $this->tabs(), 'counts' => $counts,
            'plans' => SubscriptionPlan::orderBy('sort_order')->pluck('name', 'id')->all(),
            'q' => (string) $request->query('q', ''), 'plan' => (string) $request->query('plan', ''),
        ]);
    }

    public function store(SubscriptionGrantRequest $request, GrantSubscription $grant)
    {
        $user = User::where('email', $request->validated('email'))->firstOrFail();
        $sub = $grant->handle($user, SubscriptionPlan::findOrFail($request->validated('subscription_plan_id')), $request->validated('gun'));

        return back()->with('status', __(':n kullanıcısına abonelik verildi (:d tarihine kadar).', ['n' => $user->name, 'd' => tr_date($sub->ends_at)]));
    }

    public function export(Request $request, SpreadsheetExporter $exporter)
    {
        $this->adminOnly($request);
        $tab = array_key_exists((string) $request->query('durum'), $this->tabs()) ? (string) $request->query('durum') : 'tumu';
        $query = $this->query($request, $tab)->with(['user', 'plan', 'order'])->orderBy('ends_at');

        $rows = function () use ($query) {
            yield ['Ad', 'E-posta', 'Telefon', 'Plan', 'Başlangıç', 'Bitiş', 'Durum', 'Yenilenecek mi', 'Sipariş'];
            foreach ($query->lazy(200) as $s) {
                yield [$s->user?->name, $s->user?->email, $s->user?->phone, $s->plan?->name, $s->starts_at->format('d.m.Y'), $s->ends_at->format('d.m.Y'), $s->isActive() ? 'Aktif' : $s->status->label(), $s->cancelled_at ? 'Hayır' : 'Evet', $s->order?->number ?? 'Elle verildi'];
            }
        };

        return $exporter->download('aboneler-'.now()->format('Y-m-d'), ['Aboneler' => $rows()], $request->query('format') === 'xlsx' ? 'xlsx' : 'csv');
    }

    /** @return array<string, string> */
    private function tabs(): array
    {
        return ['aktif' => __('Aktif'), 'bitiyor' => __('7 gün içinde bitiyor'), 'yenilenmeyecek' => __('Yenilenmeyecek'), 'suresi-dolan' => __('Süresi dolan'), 'iptal' => __('Sonlandırılan'), 'tumu' => __('Tümü')];
    }

    private function scope(Builder $q, string $tab): Builder
    {
        $active = fn (Builder $b) => $b->where('status', 'active')->where('ends_at', '>', now());

        return match ($tab) {
            'aktif' => $active($q),
            'bitiyor' => $active($q)->where('ends_at', '<=', now()->addDays(7)),
            'yenilenmeyecek' => $active($q)->whereNotNull('cancelled_at'),
            'suresi-dolan' => $q->where(fn ($w) => $w->where('status', 'expired')->orWhere(fn ($x) => $x->where('status', 'active')->where('ends_at', '<=', now()))),
            'iptal' => $q->where('status', 'cancelled'),
            default => $q,
        };
    }

    private function query(Request $request, string $tab): Builder
    {
        $q = $this->scope(Subscription::query(), $tab);
        if ($plan = (int) $request->query('plan')) {
            $q->where('subscription_plan_id', $plan);
        }
        if (($term = trim((string) $request->query('q'))) !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $q->whereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like));
        }

        return $q;
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
