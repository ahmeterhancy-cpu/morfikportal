<?php

namespace Database\Seeders;

use App\Models\CertificateTemplate;
use Illuminate\Database\Seeder;

/**
 * Varsayılan sertifika şablonu (data/certificate_templates.json; ilk sürümün PDF görünümü).
 * İdempotent: tabloda şablon varsa hiçbir şey yapmaz, yönetimden yapılan değişiklikler ezilmez.
 */
class CertificateTemplateSeeder extends Seeder
{
    public function run(): void
    {
        if (CertificateTemplate::query()->exists()) {
            return;
        }

        $rows = json_decode((string) file_get_contents(database_path('seeders/data/certificate_templates.json')), true) ?: [];
        foreach ($rows as $row) {
            CertificateTemplate::firstOrCreate(['name' => $row['name']], $row);
        }
    }
}
