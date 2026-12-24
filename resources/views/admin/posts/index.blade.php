@php($tabs = ['' => __('Tümü'), 'published' => __('Yayında'), 'scheduled' => __('Planlı'), 'draft' => __('Taslak')])
<x-layouts.admin :title="__('Blog')" :subtitle="__('Yazılar, kategoriler ve yayın takvimi')">
    <x-slot:actions>
        <x-ui.button :href="route('admin.post-categories.index')" variant="secondary" size="sm">{{ __('Kategoriler') }}</x-ui.button>
        <x-ui.button :href="route('admin.posts.create')" size="sm">{{ __('Yeni yazı') }}</x-ui.button>
    </x-slot:actions>
    @include('admin.content._tabs')
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <nav class="-mx-1 flex gap-1 overflow-x-auto border-b border-line px-1" aria-label="{{ __('Durum') }}">
        @foreach ($tabs as $key => $label)
            <a href="{{ request()->fullUrlWithQuery(['durum' => $key ?: null, 'page' => null]) }}" @if ($tab === $key) aria-current="page" @endif
               @class(['inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 px-3 py-2.5 text-sm', 'border-brand font-medium text-brand' => $tab === $key, 'border-transparent text-muted hover:text-ink' => $tab !== $key])>
                {{ $label }}<span class="rounded-sm bg-paper px-1.5 text-xs tabular-nums text-muted">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    <form method="GET" class="mt-4 flex flex-wrap items-center gap-2">
        @if ($tab !== '')<input type="hidden" name="durum" value="{{ $tab }}">@endif
        <div class="w-56"><x-ui.input name="q" type="search" :value="$q" :placeholder="__('Başlıkta ara…')" aria-label="{{ __('Ara') }}" /></div>
        @if ($categories)<div class="w-48"><x-ui.select name="kategori" :value="request('kategori')" :options="$categories" :placeholder="__('Tüm kategoriler')" aria-label="{{ __('Kategori') }}" /></div>@endif
        <x-ui.button type="submit" variant="secondary">{{ __('Uygula') }}</x-ui.button>
    </form>

    <div class="mt-5">
        @if ($posts->isEmpty())
            <x-ui.empty :title="__('Yazı yok')"><x-ui.button :href="route('admin.posts.create')" size="sm">{{ __('İlk yazıyı ekle') }}</x-ui.button></x-ui.empty>
        @else
            <ul class="divide-y divide-line overflow-hidden rounded-lg border border-line bg-surface">
                @foreach ($posts as $post)
                    <li class="flex items-center gap-3 p-3 sm:gap-4">
                        <span class="hidden h-12 w-20 shrink-0 overflow-hidden rounded bg-brand-50 sm:block">@if ($post->cover_path)<img src="{{ upload_url($post->cover_path) }}" alt="" class="size-full object-cover">@endif</span>
                        <span class="min-w-0 flex-1">
                            <a href="{{ route('admin.posts.edit', $post) }}" class="font-medium break-words text-brand hover:underline">{{ $post->title }}</a>
                            <span class="block text-xs text-muted">{{ $post->category?->name ?? __('Kategorisiz') }}@if ($post->published_at) · {{ $post->published_at->format('d.m.Y H:i') }}@endif @if ($post->is_featured) · {{ __('Öne çıkan') }}@endif</span>
                        </span>
                        @if ($post->isLive())<x-ui.badge tone="success">{{ __('Yayında') }}</x-ui.badge>
                        @elseif ($post->isScheduled())<x-ui.badge tone="brand">{{ __('Planlı') }}</x-ui.badge>
                            <form method="POST" action="{{ route('admin.posts.publish-now', $post) }}">@csrf<button class="shrink-0 text-sm text-brand underline">{{ __('Şimdi yayınla') }}</button></form>
                        @else<x-ui.badge tone="warning">{{ __('Taslak') }}</x-ui.badge>@endif
                        <a href="{{ url('/blog/'.$post->slug) }}" target="_blank" rel="noopener" class="grid size-9 shrink-0 place-items-center rounded-md text-muted hover:bg-paper hover:text-ink" aria-label="{{ __('Görüntüle: :t', ['t' => $post->title]) }}"><x-layouts.icon name="external" class="size-4" /></a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $posts->links() }}</div>
        @endif
    </div>
</x-layouts.admin>
