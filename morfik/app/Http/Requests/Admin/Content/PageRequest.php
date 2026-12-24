<?php

namespace App\Http\Requests\Admin\Content;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Validation\Rule;

class PageRequest extends AdminRequest
{
    public function rules(): array
    {
        $page = $this->route('page');
        $creating = ! $page instanceof Page;
        $slugEditable = $creating || ! $page->isSystem();

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => $slugEditable ? ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('pages', 'slug')->ignore($creating ? null : $page->id)] : ['prohibited'],
            'body' => ['nullable', 'string', 'max:300000'],
            'status' => ['required', Rule::enum(PageStatus::class)],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'show_in_footer' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'başlık', 'body' => 'içerik', 'slug' => 'adres', 'meta_title' => 'SEO başlığı', 'meta_description' => 'SEO açıklaması', 'note' => 'değişiklik notu'];
    }

    public function messages(): array
    {
        return ['slug.regex' => __('Adres yalnız küçük harf, rakam ve tire içerebilir.'), 'slug.prohibited' => __('Bu sayfanın adresi değiştirilemez.')];
    }
}
