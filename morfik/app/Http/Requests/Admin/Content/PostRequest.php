<?php

namespace App\Http\Requests\Admin\Content;

use App\Enums\PageStatus;
use App\Models\Post;
use Illuminate\Validation\Rule;

class PostRequest extends AdminRequest
{
    public function rules(): array
    {
        $post = $this->route('post');

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:200', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('posts', 'slug')->ignore($post instanceof Post ? $post->id : null)],
            'post_category_id' => ['nullable', 'integer', 'exists:post_categories,id'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:300000'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'cover_alt' => ['nullable', 'string', 'max:200'],
            'remove_cover' => ['nullable', 'boolean'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:300'],
            'status' => ['required', Rule::enum(PageStatus::class)],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'başlık', 'slug' => 'adres', 'body' => 'içerik', 'cover' => 'kapak görseli', 'published_at' => 'yayın tarihi', 'seo_title' => 'SEO başlığı', 'seo_description' => 'SEO açıklaması'];
    }

    public function messages(): array
    {
        return ['slug.regex' => __('Adres yalnız küçük harf, rakam ve tire içerebilir.')];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($this->input('status') === PageStatus::Published->value && blank(strip_tags((string) $this->input('body')))) {
                $validator->errors()->add('body', __('Boş içerik yayımlanamaz.'));
            }
        }];
    }

    public function publishedAt(): ?\Illuminate\Support\Carbon
    {
        return $this->dateOrNull($this->validated('published_at'));
    }
}
