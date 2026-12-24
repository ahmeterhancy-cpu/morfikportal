<?php

namespace App\Models;

use App\Enums\ConsultingDelivery;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConsultingPackage extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'delivery' => ConsultingDelivery::class,
            'category' => \App\Enums\ConsultingCategory::class,
            'locations' => 'array',
            'session_plan' => 'array',
        ];
    }

    public function credits()
    {
        return $this->hasMany(ConsultingCredit::class);
    }

    /** Yüz yüze görüşülebilen şehirler (yüz yüze yoksa boş). @return list<string> */
    public function cities(): array
    {
        return $this->delivery?->allowsInPerson() ? array_values(array_filter($this->locations ?? [])) : [];
    }

    /** "Online veya yüz yüze · Kıbrıs, Aydın, Ankara" */
    public function deliveryText(): string
    {
        $cities = $this->cities();

        return ($this->delivery ?? ConsultingDelivery::Online)->label().($cities ? ' · '.implode(', ', $cities) : '');
    }
}
