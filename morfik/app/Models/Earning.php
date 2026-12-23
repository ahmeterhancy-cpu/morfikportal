<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Earning extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['available_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function payout()
    {
        return $this->belongsTo(Payout::class);
    }

    /** İade süresi dolmuş, henüz ödenmemiş (ödenebilir). */
    public function scopePayable(Builder $q): Builder
    {
        return $q->where('status', 'open')->where('available_at', '<=', now());
    }

    /** İade süresi dolmamış, bekleyen. */
    public function scopeHeld(Builder $q): Builder
    {
        return $q->where('status', 'open')->where('available_at', '>', now());
    }
}
