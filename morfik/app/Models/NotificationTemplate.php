<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Yönetimden düzenlenen e-posta şablonu (yoksa koddaki varsayılan metin kullanılır). */
class NotificationTemplate extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
