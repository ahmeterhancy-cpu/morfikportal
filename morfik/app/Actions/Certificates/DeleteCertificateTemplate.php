<?php

namespace App\Actions\Certificates;

use App\Models\CertificateTemplate;
use App\Support\ImageUpload;
use Illuminate\Validation\ValidationException;

/**
 * Şablonu siler. Varsayılan şablon ve bir kursta/etkinlikte seçili şablon silinmez.
 * Bu şablonla verilmiş sertifikaların saklı PDF'leri durur; yeniden üretilirse kursun güncel şablonu kullanılır.
 */
class DeleteCertificateTemplate
{
    public function handle(CertificateTemplate $template): void
    {
        if ($reason = $template->deleteBlocker()) {
            throw ValidationException::withMessages(['template' => $reason]);
        }

        foreach (CertificateTemplate::IMAGE_FIELDS as $field) {
            ImageUpload::delete($template->{$field});
        }
        $template->delete();
    }
}
