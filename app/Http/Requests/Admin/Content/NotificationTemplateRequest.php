<?php

namespace App\Http\Requests\Admin\Content;

use App\Services\Notifications\TemplateCatalog;

class NotificationTemplateRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:190'],
            'body' => ['required', 'string', 'max:5000'],
            'action_label' => ['nullable', 'string', 'max:60'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['subject' => 'konu', 'body' => 'metin', 'action_label' => 'düğme metni'];
    }

    public function after(): array
    {
        return [function ($validator) {
            $key = (string) $this->route('key');
            foreach (['subject', 'body', 'action_label'] as $field) {
                if ($unknown = TemplateCatalog::unknownPlaceholders($key, (string) $this->input($field))) {
                    $validator->errors()->add($field, __('Bu şablonda olmayan yer tutucu: :p', ['p' => implode(', ', $unknown)]));
                }
            }
        }];
    }
}
