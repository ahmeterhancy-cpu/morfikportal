@php($editing = $post->exists)
<x-layouts.admin :title="$editing ? $post->title : __('Yeni yazı')" :subtitle="$editing ? ($post->isLive() ? __('Yayında') : ($post->isScheduled() ? __('Planlı') : __('Taslak'))) : __('Blog')">
    <x-slot:actions>
        <x-ui.button :href="route('admin.posts.index')" variant="secondary" size="sm">{{ __('Listeye dön') }}</x-ui.button>
        @if ($editing)<x-ui.button :href="url('/blog/'.$post->slug)" variant="secondary" size="sm" target="_blank">{{ $post->isLive() ? __('Görüntüle') : __('Önizle') }}</x-ui.button>@endif
        <x-ui.button type="submit" form="yazi-form" size="sm">{{ __('Kaydet') }}</x-ui.button>
    </x-slot:actions>
    @include('admin.content._tabs')
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <form id="yazi-form" method="POST" action="{{ $editing ? route('admin.posts.update', $post) : route('admin.posts.store') }}" enctype="multipart/form-data"
          class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]" x-data="{ seoT: @js(old('seo_title', $post->seo_title ?? '')), seoD: @js(old('seo_description', $post->seo_description ?? '')) }">
        @csrf @if ($editing) @method('PUT') @endif
        <div class="min-w-0 space-y-6">
            <x-admin.section :title="__('İçerik')" icon="file">
                <div class="space-y-4">
                    <x-ui.input name="title" :label="__('Başlık')" :value="$post->title" maxlength="200" required />
                    <x-ui.input name="slug" :label="__('Adres (boşsa başlıktan)')" :value="$post->slug" maxlength="200" placeholder="ornek-yazi" class="font-mono text-sm" />
                    <x-ui.textarea name="excerpt" :label="__('Özet')" rows="2" maxlength="500">{{ $post->excerpt }}</x-ui.textarea>
                    <x-ui.textarea name="body" :label="__('Metin (HTML: p, h2–h4, ul/ol, a, strong, em, blockquote)')" rows="18" class="font-mono text-sm">{{ $post->body }}</x-ui.textarea>
                </div>
            </x-admin.section>
            <x-admin.section :title="__('Arama motoru')" icon="chart">
                <div class="space-y-4">
                    <div><x-ui.input name="seo_title" :label="__('SEO başlığı')" :value="$post->seo_title" maxlength="70" x-model="seoT" /><p class="mt-1 text-right text-xs text-muted" x-text="seoT.length + ' / 60'"></p></div>
                    <div><x-ui.textarea name="seo_description" :label="__('SEO açıklaması')" rows="2" maxlength="300" x-model="seoD">{{ $post->seo_description }}</x-ui.textarea><p class="mt-1 text-right text-xs text-muted" x-text="seoD.length + ' / 160'"></p></div>
                </div>
            </x-admin.section>
        </div>
        <div class="space-y-6">
            <x-admin.section :title="__('Yayın')" icon="calendar">
                <div class="space-y-4">
                    <x-ui.select name="status" :label="__('Durum')" :value="$post->status?->value ?? 'draft'" :options="\App\Enums\PageStatus::options()" />
                    <x-ui.input name="published_at" type="datetime-local" :label="__('Yayın tarihi (ileri tarih = planlı)')" :value="$post->published_at?->format('Y-m-d\TH:i')" :hint="__('Site saati: :t', ['t' => now()->format('d.m.Y H:i')])" />
                    @if ($post->exists && $post->isScheduled())
                        <div class="rounded-md border border-brand/30 bg-brand-50 p-3 text-sm">
                            <p>{{ __(':t tarihinde yayına girecek.', ['t' => $post->published_at->format('d.m.Y H:i')]) }}</p>
                            <x-ui.button type="submit" form="simdi-yayinla" size="sm" class="mt-2">{{ __('Şimdi yayınla') }}</x-ui.button>
                        </div>
                    @endif
                    <x-ui.select name="post_category_id" :label="__('Kategori')" :value="$post->post_category_id" :options="$categories" :placeholder="__('Kategorisiz')" />
                    <div class="divide-y divide-line rounded-md border border-line px-3"><x-ui.switch name="is_featured" :checked="(bool) $post->is_featured">{{ __('Öne çıkar') }}</x-ui.switch></div>
                </div>
            </x-admin.section>
            <x-admin.section :title="__('Kapak')" icon="layout">
                <div class="space-y-3">
                    <div class="aspect-[16/9] overflow-hidden rounded-md border border-line bg-brand-50">@if ($post->cover_path)<img src="{{ upload_url($post->cover_path) }}" alt="" class="size-full object-cover">@endif</div>
                    <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="block w-full" aria-label="{{ __('Kapak görseli') }}">
                    @if ($post->cover_path)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_cover" value="1" class="size-5 rounded border-line-strong text-brand"> {{ __('Kapağı kaldır') }}</label>@endif
                    <x-ui.input name="cover_alt" :label="__('Görsel açıklaması')" :value="$post->cover_alt" maxlength="200" />
                </div>
            </x-admin.section>
            <x-ui.button type="submit" class="w-full">{{ __('Kaydet') }}</x-ui.button>
        </div>
    </form>

    @if ($editing)
        <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" class="mt-8 border-t border-line pt-6" onsubmit="return confirm(this.dataset.c)" data-c="{{ __('Yazı kalıcı olarak silinsin mi?') }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Yazıyı sil') }}</x-ui.button></form>
    @endif
    @if ($post->exists && ! $post->isLive())
        <form id="simdi-yayinla" method="POST" action="{{ route('admin.posts.publish-now', $post) }}" class="hidden">@csrf</form>
    @endif
</x-layouts.admin>
