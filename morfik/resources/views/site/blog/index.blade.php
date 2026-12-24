@php($title = $category ? $category->name : __('Blog'))
<x-layouts.site :title="$title" :description="$category?->description ?: __('Morfik Portal blog yazıları.')">
    <x-slot:head><link rel="alternate" type="application/rss+xml" title="{{ __('Blog') }}" href="{{ url('/blog/rss.xml') }}"></x-slot:head>
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="$category ? [__('Blog') => url('/blog'), $category->name => null] : [__('Blog') => null]" />
        <h1 class="mt-4 text-3xl md:text-4xl">{{ $title }}</h1>
        @if ($category?->description)<p class="mt-2 max-w-2xl text-muted">{{ $category->description }}</p>@endif

        <div class="mt-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            @if ($categories->isNotEmpty())
                <nav class="-mx-1 flex gap-1.5 overflow-x-auto px-1 pb-1" aria-label="{{ __('Kategoriler') }}">
                    <a href="{{ url('/blog') }}" @class(['inline-flex h-9 shrink-0 items-center rounded-md border px-3 text-sm', 'border-brand bg-brand-50 font-medium text-brand' => ! $category, 'border-line bg-surface text-muted hover:text-ink' => $category])>{{ __('Tümü') }}</a>
                    @foreach ($categories as $c)
                        <a href="{{ url('/blog/kategori/'.$c->slug) }}" @class(['inline-flex h-9 shrink-0 items-center rounded-md border px-3 text-sm', 'border-brand bg-brand-50 font-medium text-brand' => $category?->is($c), 'border-line bg-surface text-muted hover:text-ink' => ! $category?->is($c)])>{{ $c->name }}</a>
                    @endforeach
                </nav>
            @endif
            <form method="GET" class="flex w-full gap-2 md:w-80">
                <x-ui.input name="q" type="search" :value="$q" :placeholder="__('Yazılarda ara…')" aria-label="{{ __('Ara') }}" />
                <x-ui.button type="submit" variant="secondary">{{ __('Ara') }}</x-ui.button>
            </form>
        </div>

        <div class="mt-8">
            @if ($posts->isEmpty())
                <x-ui.empty :title="__('Henüz yazı yok')" />
            @else
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">@foreach ($posts as $post)@include('site.blog._card')@endforeach</div>
                <div class="mt-8">{{ $posts->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts.site>
