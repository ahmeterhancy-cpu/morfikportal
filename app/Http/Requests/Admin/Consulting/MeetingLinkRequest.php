<?php

namespace App\Http\Requests\Admin\Consulting;

use Illuminate\Foundation\Http\FormRequest;

/** Boş bağlantı = MeetingProvider ile oluştur. */
class MeetingLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage', $this->route('appointment'));
    }

    public function rules(): array
    {
        return ['meeting_url' => ['nullable', 'url:http,https', 'max:500']];
    }

    public function attributes(): array
    {
        return ['meeting_url' => __('görüşme bağlantısı')];
    }
}
