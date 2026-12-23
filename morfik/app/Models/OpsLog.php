<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpsLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['action', 'status', 'ip', 'user_agent', 'output', 'duration_ms'];

    protected function casts(): array
    {
        return [
            'duration_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
