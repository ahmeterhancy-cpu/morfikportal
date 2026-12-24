<?php

namespace App\Actions\Certificates;

use App\Models\CertificateTemplate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Şablonun kopyası (varsayılan değil). Görseller de kopyalanır; biri silinince diğeri bozulmaz. */
class DuplicateCertificateTemplate
{
    public function handle(CertificateTemplate $template): CertificateTemplate
    {
        $copy = $template->replicate(['is_default']);
        $copy->name = Str::limit(__(':name (kopya)', ['name' => $template->name]), 120, '');
        $copy->is_default = false;

        $disk = Storage::disk('public_uploads');
        foreach (CertificateTemplate::IMAGE_FIELDS as $field) {
            $path = $template->{$field};
            if ($path && $disk->exists($path)) {
                $new = 'certificates/'.Str::lower(Str::random(20)).'.'.pathinfo($path, PATHINFO_EXTENSION);
                $disk->copy($path, $new);
                $copy->{$field} = $new;
            } else {
                $copy->{$field} = null;
            }
        }
        $copy->save();

        return $copy;
    }
}
