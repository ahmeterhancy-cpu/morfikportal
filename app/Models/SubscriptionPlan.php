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
            'is_active' => 'boolean',
        ];
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'subscription_plan_course');
    }
}
