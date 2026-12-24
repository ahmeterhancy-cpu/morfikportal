<?php

namespace App\Models;

use App\Enums\ContactStatus;
use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => ContactStatus::class,
            'replied_at' => 'datetime',
        ];
    }

    public function replier()
    {
        return $this->belongsTo(User::class, 'replied_by');
    }
}
