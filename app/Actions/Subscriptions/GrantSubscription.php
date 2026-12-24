<?php

namespace App\Actions\Subscriptions;

use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;

/**
 * Yönetici siparişsiz abonelik verir (hediye, telafi). Aynı planda aktif abonelik varsa süre onun bitişine eklenir
 * (satın almadaki kuralla aynı). Gün verilmezse planın dönemi (1 ay / 1 yıl) kullanılır.
 */
class GrantSubscription
{
    public function handle(User $user, SubscriptionPlan $plan, ?int $days = null): Subscription
    {
        $active = Subscription::where('user_id', $user->id)->where('subscription_plan_id', $plan->id)
            ->where('status', 'active')->where('ends_at', '>', now())->orderByDesc('ends_at')->first();

        $start = $active ? $active->ends_at->copy() : now();
        $end = $days ? $start->copy()->addDays($days) : ($plan->period->value === 'yearly' ? $start->copy()->addYear() : $start->copy()->addMonth());

        return Subscription::create(['user_id' => $user->id, 'subscription_plan_id' => $plan->id, 'order_id' => null, 'starts_at' => $start, 'ends_at' => $end, 'status' => 'active']);
    }
}
