<?php

namespace App\Models;

use App\Enums\CertificateColor;
use App\Enums\CertificateLayout;
use App\Enums\CertificateOrientation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Sertifika şablonu. Tam olarak bir tanesi varsayılandır (is_default); kurs/etkinlik seçmezse o kullanılır. */
class CertificateTemplate extends Model
{
    protected $guarded = ['id'];

    /** Metinlerde kullanılabilen yer tutucular ({ad_soyad} biçiminde yazılır) */
    public const PLACEHOLDERS = ['ad_soyad', 'kurs', 'tarih', 'sure', 'egitmen', 'numara', 'kod'];

    /** Görsel kolonları (public_uploads diski) */
    public const IMAGE_FIELDS = ['background_path', 'signer1_signature_path', 'signer2_signature_path'];

    protected function casts(): array
    {
        return [
            'layout' => CertificateLayout::class,
            'orientation' => CertificateOrientation::class,
            'primary_color' => CertificateColor::class,
            'accent_color' => CertificateColor::class,
            'show_logo' => 'boolean',
            'show_qr' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    /** Mevcut PDF görünümüne eşdeğer başlangıç değerleri (seed ve kayıtsız yedek) */
    public static function defaults(): array
    {
        return [
            'name' => __('Standart sertifika'),
            'layout' => CertificateLayout::Classic,
            'orientation' => CertificateOrientation::Landscape,
            'primary_color' => CertificateColor::Brand,
            'accent_color' => CertificateColor::Ink,
            'title' => __('Başarı Sertifikası'),
            'intro_text' => __('Bu belge, aşağıda adı yazılı katılımcının'),
            'body_text' => __('aşağıdaki eğitimi başarıyla tamamladığını belgelemektedir'),
            'show_logo' => true,
            'show_qr' => true,
        ];
    }

    /** Varsayılan şablon; tablo boşsa kaydedilmemiş yedek (eski görünüm) */
    public static function resolveDefault(): self
    {
        return static::query()->where('is_default', true)->orderBy('id')->first()
            ?? static::query()->orderBy('id')->first()
            ?? new static(static::defaults());
    }

    public static function options(): array
    {
        return static::query()->orderByDesc('is_default')->orderBy('name')->pluck('name', 'id')->all();
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    /** Silmeyi engelleyen neden; yoksa null */
    public function deleteBlocker(): ?string
    {
        if ($this->is_default) {
            return __('Varsayılan şablon silinemez. Önce başka bir şablonu varsayılan yapın.');
        }
        if (($n = Course::where('certificate_template_id', $this->id)->count()) > 0) {
            return __('Bu şablon :n kurs veya etkinlikte kullanılıyor; önce onlarda başka şablon seçin.', ['n' => $n]);
        }

        return null;
    }

    /** @return list<array{name: ?string, title: ?string, image: ?string}> boş olmayan imzacılar */
    public function signers(): array
    {
        $out = [];
        foreach ([1, 2] as $i) {
            if (filled($this->{"signer{$i}_name"}) || filled($this->{"signer{$i}_signature_path"})) {
                $out[] = ['name' => $this->{"signer{$i}_name"}, 'title' => $this->{"signer{$i}_title"}, 'image' => $this->{"signer{$i}_signature_path"}];
            }
        }

        return $out;
    }
}
