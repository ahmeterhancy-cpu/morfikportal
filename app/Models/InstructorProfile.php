<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class InstructorProfile extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_public' => 'boolean', 'is_featured' => 'boolean'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true)->whereHas('user', fn ($u) => $u->role('egitmen'));
    }

    public function getNameAttribute(): string
    {
        return (string) $this->user?->name;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? upload_url($this->photo_path) : null;
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name)) ?: [];

        return mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1).mb_substr(end($parts) ?: '', 0, 1));
    }

    /** @return list<string> */
    public function specialtyList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->specialties))));
    }

    /** Sosyal bağlantılar: yalnız http(s) adresleri (javascript: vb. engellenir). */
    public function links(): array
    {
        $out = [];
        foreach (['website' => __('Web sitesi'), 'linkedin' => 'LinkedIn', 'instagram' => 'Instagram', 'youtube' => 'YouTube'] as $key => $label) {
            if ($this->{$key} && preg_match('#^https?://#i', $this->{$key})) {
                $out[$label] = $this->{$key};
            }
        }

        return $out;
    }
}
