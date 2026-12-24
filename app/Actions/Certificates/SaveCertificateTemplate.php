<?php

namespace App\Actions\Certificates;

use App\Models\CertificateTemplate;
use App\Support\ImageUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** Şablonu oluşturur/günceller; görselleri public_uploads/certificates altına yazar. İlk şablon varsayılan olur. */
class SaveCertificateTemplate
{
    /** Görsel kolonu => [form dosya alanı, kaldır kutusu, en büyük genişlik] */
    public const IMAGES = [
        'background_path' => ['background', 'remove_background', 2400],
        'signer1_signature_path' => ['signer1_signature', 'remove_signer1_signature', 800],
        'signer2_signature_path' => ['signer2_signature', 'remove_signer2_signature', 800],
    ];

    /**
     * @param  array<string, mixed>  $data  CertificateTemplateRequest::validated()
     * @param  array<string, UploadedFile|null>  $files
     */
    public function handle(CertificateTemplate $template, array $data, array $files = []): CertificateTemplate
    {
        $template->fill(self::attributes($data));

        foreach (self::IMAGES as $column => [$input, $remove]) {
            if (($files[$input] ?? null) instanceof UploadedFile) {
                ImageUpload::delete($template->{$column});
                $template->{$column} = ImageUpload::store($files[$input], 'certificates', self::IMAGES[$column][2]);
            } elseif (! empty($data[$remove])) {
                ImageUpload::delete($template->{$column});
                $template->{$column} = null;
            }
        }

        DB::transaction(function () use ($template) {
            if (! $template->exists && ! CertificateTemplate::where('is_default', true)->exists()) {
                $template->is_default = true;
            }
            $template->save();
        });

        return $template;
    }

    /** Form verisinden yalnız şablon kolonları */
    public static function attributes(array $data): array
    {
        return [
            'name' => $data['name'],
            'layout' => $data['layout'],
            'orientation' => $data['orientation'],
            'primary_color' => $data['primary_color'],
            'accent_color' => $data['accent_color'],
            'title' => $data['title'],
            'intro_text' => $data['intro_text'] ?? null,
            'body_text' => $data['body_text'] ?? null,
            'signer1_name' => $data['signer1_name'] ?? null,
            'signer1_title' => $data['signer1_title'] ?? null,
            'signer2_name' => $data['signer2_name'] ?? null,
            'signer2_title' => $data['signer2_title'] ?? null,
            'show_logo' => (bool) ($data['show_logo'] ?? false),
            'show_qr' => (bool) ($data['show_qr'] ?? false),
        ];
    }
}
