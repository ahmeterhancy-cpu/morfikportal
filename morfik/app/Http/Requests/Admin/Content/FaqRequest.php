<?php

namespace App\Http\Requests\Admin\Content;

class FaqRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:5000'],
            'category' => ['nullable', 'string', 'max:80'],
            'is_published' => ['nullable', 'boolean'],
            'show_on_courses' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['question' => 'soru', 'answer' => 'yanıt', 'category' => 'kategori'];
    }

    public function payload(): array
    {
        $v = $this->validated();

        return [
            'question' => $v['question'], 'answer' => $v['answer'],
            'category' => filled($v['category'] ?? null) ? trim($v['category']) : null,
            'is_published' => $this->boolean('is_published'), 'show_on_courses' => $this->boolean('show_on_courses'),
        ];
    }
}
