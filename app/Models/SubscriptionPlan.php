<?php

namespace App\Models;

use App\Enums\SubscriptionPeriod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'period' => SubscriptionPeriod::class,
            'includes_all_courses' => 'boolean',
            'features' => 'array',
            'member_discount' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'subscription_plan_course');
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'subscription_plan_id');
    }

    /** Kullanıcının aktif aboneliklerinden en yüksek üye indirimi (%), yoksa 0. */
    public static function memberDiscountFor(?User $user): int
    {
        if (! $user) {
            return 0;
        }

        return (int) $user->subscriptions()
            ->where('status', \App\Enums\SubscriptionStatus::Active)
            ->where('ends_at', '>', now())
            ->join('subscription_plans', 'subscription_plans.id', '=', 'subscriptions.subscription_plan_id')
            ->max('subscription_plans.member_discount');
    }
}
