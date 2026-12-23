<?php

namespace App\Services\Learning;

use App\Models\Certificate;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/** Sertifika PDF'i (dompdf, saf PHP). İlk indirmede üretilir ve private diskte saklanır. */
class CertificatePdf
{
    public static function verifyUrl(Certificate $certificate): string
    {
        return url('/sertifika-dogrula?kod='.$certificate->verification_code);
    }

    public function path(Certificate $certificate): string
    {
        if ($certificate->pdf_path && Storage::disk('local')->exists($certificate->pdf_path)) {
            return $certificate->pdf_path;
        }

        $qr = (new Writer(new ImageRenderer(new RendererStyle(160, 0), new SvgImageBackEnd)))->writeString(self::verifyUrl($certificate));
        $pdf = Pdf::loadView('certificates.pdf', [
            'certificate' => $certificate->loadMissing(['user', 'course']),
            'qr' => 'data:image/svg+xml;base64,'.base64_encode($qr),
            'company' => setting('company.title', config('app.name')),
            'logo' => 'data:image/png;base64,'.base64_encode((string) @file_get_contents(public_path('img/logo-compact.png'))),
        ])->setPaper('a4', 'landscape');

        $path = 'certificates/'.$certificate->number.'.pdf';
        Storage::disk('local')->put($path, $pdf->output());
        $certificate->update(['pdf_path' => $path]);

        return $path;
    }
}
