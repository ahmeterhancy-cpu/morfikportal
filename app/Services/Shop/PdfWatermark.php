<?php

namespace App\Services\Shop;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use setasign\Fpdi\Fpdi;
use Throwable;

/**
 * İndirilen PDF'in her sayfasının altına alıcı bilgisi işler (kopyalayıp paylaşmayı caydırır).
 * Saf PHP (FPDI + FPDF), paylaşımlı hostingde çalışır. FPDI'nin ücretsiz sürümü bazı yeni sıkıştırma
 * biçimlerini (PDF 1.5+ nesne akışları) açamaz; o durumda null döner ve dosya filigransız iner.
 */
class PdfWatermark
{
    /** @return string|null filigranlı PDF içeriği; işlenemezse null */
    public function apply(string $sourcePath, string $text): ?string
    {
        try {
            $pdf = new Fpdi;
            $pdf->SetAutoPageBreak(false);
            $pages = $pdf->setSourceFile($sourcePath);
            // FPDF çekirdek yazı tipleri Türkçe harf içermez: metin ASCII'ye çevrilir (ğ→g, ş→s)
            $line = Str::ascii($text);

            for ($i = 1; $i <= $pages; $i++) {
                $tpl = $pdf->importPage($i);
                $size = $pdf->getTemplateSize($tpl);
                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($tpl);

                $pdf->SetFont('Helvetica', '', 7);
                $pdf->SetTextColor(120, 120, 120);
                $pdf->SetXY(0, $size['height'] - 7);
                $pdf->Cell($size['width'], 4, $line, 0, 0, 'C');
            }

            return $pdf->Output('S');
        } catch (Throwable $e) {
            Log::warning('PDF filigranı işlenemedi, dosya filigransız gönderildi.', ['file' => basename($sourcePath), 'error' => $e->getMessage()]);

            return null;
        }
    }
}
