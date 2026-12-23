<?php

namespace App\Models;

use App\Services\Texts\TextOverrides;
use Illuminate\Database\Eloquent\Model;

class TextOverride extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saving(fn (self $t) => $t->key_hash = sha1($t->key));
        static::saved(fn () => TextOverrides::flush());
        static::deleted(fn () => TextOverrides::flush());
    }
}
