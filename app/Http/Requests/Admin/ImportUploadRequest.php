<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** İçe aktarma dosyası: CSV/TXT/XLSX, en çok 2 MB. Yetki denetleyicide (tür + sınav Policy). */
class ImportUploadRequest extends FormRequest
{
    public const MAX_KB = 2048;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:'.self::MAX_KB, 'extensions:csv,txt,xlsx'],
            'quiz_id' => ['nullable', 'integer'],
        ];
    }

    public function attributes(): array
    {
        return ['file' => __('dosya'), 'quiz_id' => __('sınav')];
    }

    public function messages(): array
    {
        return [
            'file.extensions' => __('Yalnız CSV veya XLSX dosyası yüklenebilir.'),
            'file.max' => __('Dosya en çok 2 MB olabilir.'),
        ];
    }
}
