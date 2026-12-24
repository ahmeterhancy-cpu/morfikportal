<?php

namespace App\Services\Learning;

use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Course;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Sertifika PDF'i (dompdf, saf PHP). İlk indirmede üretilir ve private diskte saklanır.
 * Şablon: sertifikada saklanan şablon → kursun/etkinliğin şablonu → varsayılan şablon.
 */
class CertificatePdf
{
    public static function verifyUrl(Certificate $certificate): string
    {
        return url('/sertifika-dogrula?kod='.$certificate->verification_code);
    }

    /** Kursun/etkinliğin şablonu; seçilmemişse varsayılan */
    public function templateFor(?Course $course): CertificateTemplate
    {
        $id = $course?->certificate_template_id;

        return ($id ? CertificateTemplate::find($id) : null) ?? CertificateTemplate::resolveDefault();
    }

    /** Verilmiş sertifikanın şablonu: önce anlık görüntü */
    public function templateForCertificate(Certificate $certificate): CertificateTemplate
    {
        $id = $certificate->certificate_template_id;

        return ($id ? CertificateTemplate::find($id) : null) ?? $this->templateFor($certificate->course);
    }

    public function path(Certificate $certificate): string
    {
        if ($certificate->pdf_path && Storage::disk('local')->exists($certificate->pdf_path)) {
            return $certificate->pdf_path;
        }

        $certificate->loadMissing(['user', 'course.instructor', 'course.instructors']);
        $template = $this->templateForCertificate($certificate);

        $path = 'certificates/'.$certificate->number.'.pdf';
        Storage::disk('local')->put($path, $this->render($template, $this->data($certificate)));
        $certificate->update(['pdf_path' => $path, 'certificate_template_id' => $template->exists ? $template->id : null]);

        return $path;
    }

    /** Saklanan PDF'i siler, kursun güncel şablonuyla yeniden üretir. */
    public function regenerate(Certificate $certificate): string
    {
        if ($certificate->pdf_path) {
            Storage::disk('local')->delete($certificate->pdf_path);
        }
        $template = $this->templateFor($certificate->course);
        $certificate->update(['pdf_path' => null, 'certificate_template_id' => $template->exists ? $template->id : null]);

        return $this->path($certificate);
    }

    /** Verilmiş sertifikanın yer tutucu değerleri */
    public function data(Certificate $certificate): array
    {
        $course = $certificate->course;

        return [
            'ad_soyad' => (string) $certificate->user?->name,
            'kurs' => (string) $course?->title,
            'tarih' => tr_date($certificate->issued_at),
            'sure' => self::duration($course?->duration_minutes),
            'egitmen' => self::instructors($course),
            'numara' => $certificate->number,
            'kod' => $certificate->verification_code,
            'verify_url' => self::verifyUrl($certificate),
        ];
    }

    /** {egitmen}: kursun tüm eğitmenleri sırayla, virgülle. */
    private static function instructors(?Course $course): string
    {
        return $course ? ($course->instructorNames() ?: (string) $course->instructor?->name) : '';
    }

    /** Önizleme verisi: gerçek bir kurs verilirse onun adı, süresi ve eğitmeni kullanılır. */
    public function sampleData(?Course $course = null): array
    {

        return [
            'ad_soyad' => __('Ayşe Yılmaz'),
            'kurs' => $course?->title ?? __('Örnek Eğitim Programı'),
            'tarih' => tr_date(now()),
            'sure' => $course ? self::duration($course->duration_minutes) : self::duration(360),
            'egitmen' => ($course ? self::instructors($course) : '') ?: __('Eğitmen Adı'),
            'numara' => sprintf('MP-%s-%06d', now()->format('Y'), 123),
            'kod' => 'ORNEK1234567',
            'verify_url' => url('/sertifika-dogrula?kod=ORNEK1234567'),
        ];
    }

    public static function duration(?int $minutes): string
    {
        $minutes = (int) $minutes;
        if ($minutes <= 0) {
            return '';
        }
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return match (true) {
            $h > 0 && $m > 0 => __(':h saat :m dakika', ['h' => $h, 'm' => $m]),
            $h > 0 => __(':h saat', ['h' => $h]),
            default => __(':m dakika', ['m' => $m]),
        };
    }

    /** Metni HTML'e güvenli çevirir ve {yer_tutucu}ları doldurur. */
    public static function fill(?string $text, array $data): string
    {
        $html = nl2br(e((string) $text), false);
        $map = [];
        foreach (CertificateTemplate::PLACEHOLDERS as $key) {
            $map['{'.$key.'}'] = e((string) ($data[$key] ?? ''));
        }

        return strtr($html, $map);
    }

    /** Türkçe büyük harf (i → İ, ı → I) */
    public static function upper(string $text): string
    {
        return mb_strtoupper(str_replace(['i', 'ı'], ['İ', 'I'], $text), 'UTF-8');
    }

    /** @return array<string, string> {yer_tutucu} => ham değer */
    private static function rawMap(array $data): array
    {
        $map = [];
        foreach (CertificateTemplate::PLACEHOLDERS as $key) {
            $map['{'.$key.'}'] = (string) ($data[$key] ?? '');
        }

        return $map;
    }

    /**
     * Şablon + veri → dompdf HTML'i.
     *
     * @param  array<string, string>  $images  Önizlemede henüz kaydedilmemiş görseller: kolon => data URI
     */
    public function html(CertificateTemplate $template, array $data, array $images = []): string
    {
        $landscape = $template->orientation?->value !== 'portrait';
        $image = fn (string $field) => array_key_exists($field, $images) ? $images[$field] : self::imageDataUri($template->{$field});

        $signers = [];
        foreach ([1, 2] as $i) {
            $sig = $image("signer{$i}_signature_path");
            if (filled($template->{"signer{$i}_name"}) || $sig) {
                $signers[] = ['name' => $template->{"signer{$i}_name"}, 'title' => $template->{"signer{$i}_title"}, 'image' => $sig];
            }
        }

        $layout = $template->layout?->value ?? 'classic';
        $logo = (string) @file_get_contents(public_path('img/logo-compact.png'));

        return view('certificates.layouts.'.$layout, [
            't' => $template,
            'd' => $data,
            'landscape' => $landscape,
            'W' => $landscape ? 297 : 210,
            'H' => $landscape ? 210 : 297,
            'primary' => ($template->primary_color ?? \App\Enums\CertificateColor::Brand)->hex(),
            'accent' => ($template->accent_color ?? \App\Enums\CertificateColor::Ink)->hex(),
            'title' => self::fill($template->title, $data),
            'intro' => self::fill($template->intro_text, $data),
            'body' => self::fill($template->body_text, $data),
            'signers' => $signers,
            'background' => $image('background_path'),
            'qr' => $template->show_qr ? $this->qr($data['verify_url'] ?? url('/')) : null,
            'logo' => $template->show_logo && $logo !== '' ? 'data:image/png;base64,'.base64_encode($logo) : null,
            'company' => $company = (string) setting('company.title', config('app.name')),
            // CSS text-transform Türkçe i/İ'yi bilmez; büyük harf PHP'de yapılır
            'companyUpper' => self::upper($company),
            'titleUpper' => nl2br(e(self::upper(strtr((string) $template->title, self::rawMap($data)))), false),
        ])->render();
    }

    /** PDF ikili içeriği */
    public function render(CertificateTemplate $template, array $data, array $images = []): string
    {
        return Pdf::loadHTML($this->html($template, $data, $images))
            ->setPaper('a4', $template->orientation?->value === 'portrait' ? 'portrait' : 'landscape')
            ->setOption('isFontSubsettingEnabled', true) // yalnız kullanılan glifler: ~1 MB yerine birkaç yüz KB
            ->output();
    }

    private function qr(string $text): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(160, 0), new SvgImageBackEnd)))->writeString($text);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /** public_uploads diskindeki görseli dompdf için data URI yapar (uzak istek yok). */
    public static function imageDataUri(?string $path): ?string
    {
        if (! $path || ! Storage::disk('public_uploads')->exists($path)) {
            return null;
        }
        $mime = str_ends_with(strtolower($path), '.png') ? 'image/png' : 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode((string) Storage::disk('public_uploads')->get($path));
    }
}
