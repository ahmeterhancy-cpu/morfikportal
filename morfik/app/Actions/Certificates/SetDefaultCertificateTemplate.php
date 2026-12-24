<?php

namespace App\Actions\Certificates;

use App\Models\CertificateTemplate;
use Illuminate\Support\Facades\DB;

/** Tek varsayılan şablon kuralı: diğerlerinin bayrağı kaldırılır. */
class SetDefaultCertificateTemplate
{
    public function handle(CertificateTemplate $template): void
    {
        DB::transaction(function () use ($template) {
            CertificateTemplate::where('id', '!=', $template->id)->where('is_default', true)->update(['is_default' => false]);
            $template->forceFill(['is_default' => true])->save();
        });
    }
}
