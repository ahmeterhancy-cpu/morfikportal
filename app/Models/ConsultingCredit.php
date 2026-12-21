<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultingCredit extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function package()
    {
        return $this->belongsTo(ConsultingPackage::class, 'consulting_package_id');
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'consulting_credit_id');
    }
}
