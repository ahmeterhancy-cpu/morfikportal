@props(['title' => null])
@php($groups = collect(\App\Support\Navigation::admin())->groupBy('group'))
<x-layouts.base :title="$title" :noindex="true">
    <div class="flex flex-1" x-data="{ open: false }" x-on:keydown.escape.window="open = false">
        <aside class="fixed inset-y-0 left-0 z-50 w-64 -translate-x-full overflow-y-auto border-r border-line bg-surface p-4 transition-transform lg:static lg:translate-x-0 lg:shrink-0" :class="open && '!translate-x-0'">
            <a href="{{ url('/yonetim') }}" class="mb-6 block px-2"><x-ui.logo /></a>
            <nav aria-label="{{ __('Yönetim menüsü') }}" class="space-y-5">
                @foreach ($groups as $group => $items)
                    <div>
                        <p class="px-3 pb-1 text-xs font-semibold uppercase tracking-wide text-muted">{{ $group }}</p>
                        @foreach ($items as $item)
                            <a href="{{ url($item['url']) }}" @class(['block rounded-md px-3 py-2 text-[0.95rem]', 'bg-brand-50 text-brand font-medium' => \App\Support\Navigation::isActive($item['match']), 'hover:bg-line/50' => ! \App\Support\Navigation::isActive($item['match'])])>{{ $item['label'] }}</a>
                        @endforeach
                    </div>
                @endforeach
            </nav>
            <form method="POST" action="{{ url('/cikis') }}" class="mt-8 border-t border-line pt-4">@csrf
                <button class="flex items-center gap-2 px-3 py-2 text-sm text-muted hover:text-ink"><x-layouts.icon name="logout" class="size-4" />{{ __('Çıkış') }}</button>
            </form>
        </aside>
        <div x-show="open" x-cloak class="fixed inset-0 z-40 bg-ink/40 lg:hidden" x-on:click="open = false"></div>
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-line bg-paper/95 px-4 backdrop-blur lg:px-8">
                <button type="button" class="grid size-10 place-items-center rounded-md hover:bg-line/50 lg:hidden" x-on:click="open = true" aria-label="{{ __('Menü') }}"><x-layouts.icon name="menu" /></button>
                <h1 class="font-serif text-lg">{{ $title }}</h1>
                <a href="{{ url('/') }}" target="_blank" class="ml-auto inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink">{{ __('Siteyi gör') }} <x-layouts.icon name="external" class="size-4" /></a>
            </header>
            <main id="icerik" class="min-w-0 flex-1 p-4 lg:p-8">{{ $slot }}</main>
        </div>
    </div>
</x-layouts.base>
