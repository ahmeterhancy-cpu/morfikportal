<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class InstructorProfile extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_public' => 'boolean', 'is_featured' => 'boolean', 'accepts_bookings' => 'boolean'];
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

    /**
     * Biyografi HTML'i. Sade Markdown desteklenir (## ara başlık, **kalın**, numaralı/madde liste, > alıntı);
     * ham HTML kaçışlanır, tehlikeli bağlantılar atılır. Düz metin biyografiler eskisi gibi paragraflara bölünür.
     */
    public function bioHtml(): string
    {
        $html = \Illuminate\Support\Str::markdown(trim((string) $this->bio), [
            'html_input' => 'escape', 'allow_unsafe_links' => false, 'renderer' => ['soft_break' => "<br>\n"],
        ]);

        // Sayfada "Biyografi" h2; biyografi içi başlıklar bir alt seviyeye (## → h3, ### → h4)
        return (string) preg_replace_callback('#<(/?)h([1-5])>#', fn ($m) => '<'.$m[1].'h'.min(6, max(3, (int) $m[2] + 1)).'>', $html);
    }

    /** Kısa düz metin özet (kurs sayfası kartı, meta açıklama): Markdown işaretleri temizlenir. */
    public function bioExcerpt(int $limit = 180): string
    {
        $html = (string) preg_replace('#<h[1-6][^>]*>.*?</h[1-6]>#su', ' ', $this->bioHtml()); // ara başlıklar özete girmez
        $text = html_entity_decode(strip_tags(str_replace(['</p>', '</li>', '<br>'], ' ', $html)), ENT_QUOTES);

        return \Illuminate\Support\Str::limit(trim((string) preg_replace('/\s+/u', ' ', $text)), $limit);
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
