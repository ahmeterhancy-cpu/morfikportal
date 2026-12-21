<x-layouts.site :title="$page->title" :noindex="$page->status !== \App\Enums\PageStatus::Published">
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[__('Yasal') => null, $page->title => null]" />
        <h1 class="mt-4 text-3xl md:text-4xl">{{ $page->title }}</h1>
        @if ($page->status !== \App\Enums\PageStatus::Published)
            <x-ui.alert tone="warning" class="mt-5">{{ __('Bu metin henüz yayımlanmadı.') }}</x-ui.alert>
        @else
            <p class="mt-2 text-sm text-muted">{{ __('Sürüm :v · Yayın: :d', ['v' => $page->version, 'd' => tr_date($page->published_at)]) }}</p>
            <div class="prose-morfik mt-6">{!! $page->body !!}</div>
        @endif
    </div>
</x-layouts.site>
