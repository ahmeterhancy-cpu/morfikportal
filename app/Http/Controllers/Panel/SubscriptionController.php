<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $subs = Subscription::with(['plan.courses', 'order'])->where('user_id', $request->user()->id)->orderByDesc('ends_at')->get();

        return view('panel.subscription', ['subscriptions' => $subs, 'active' => $subs->first(fn ($s) => $s->isActive()), 'plans' => SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get()]);
    }

    /** İptal: ileriye dönük yenileme yok (otomatik tahsilat yok); mevcut süre sonuna kadar erişim sürer. */
    public function cancel(Request $request, Subscription $subscription)
    {
        abort_unless($subscription->user_id === $request->user()->id, 404);
        $subscription->update(['cancelled_at' => now()]);

        return back()->with('status', __('Aboneliğiniz iptal edildi. :d tarihine kadar erişiminiz sürer.', ['d' => tr_date($subscription->ends_at)]));
    }

    /** İptalden vazgeç: süre bitmemişse abonelik yeniden "yenilenecek" görünür. */
    public function resume(Request $request, Subscription $subscription)
    {
        abort_unless($subscription->user_id === $request->user()->id, 404);
        if (! $subscription->isActive() || ! $subscription->cancelled_at) {
            return back()->with('error', __('Bu abonelik için işlem yapılamaz.'));
        }
        $subscription->update(['cancelled_at' => null]);

        return back()->with('status', __('İptal geri alındı.'));
    }
}
