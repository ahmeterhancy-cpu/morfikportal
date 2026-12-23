@props(['title' => null])
<x-layouts.base :title="$title" :noindex="true" class="pb-16 lg:pb-0">
    <header class="border-b border-line bg-surface">
        <div class="container-page flex h-[4.5rem] items-center justify-between sm:h-20">
            <a href="{{ url('/') }}"><x-ui.logo /></a>
            <div class="flex items-center gap-3 text-sm">
                <span class="hidden sm:inline text-muted">{{ auth()->user()?->name }}</span>
                <form method="POST" action="{{ url('/cikis') }}">@csrf<button class="inline-flex items-center gap-1.5 rounded-md px-2 py-2 text-muted hover:text-ink"><x-layouts.icon name="logout" class="size-4" />{{ __('Çıkış') }}</button></form>
            </div>
        </div>
    </header>
    <div class="container-page flex flex-1 gap-8 py-6 lg:py-10">
        <aside class="hidden lg:block w-56 shrink-0">
            <nav class="sticky top-6 space-y-1" aria-label="{{ __('Panel menüsü') }}">
                @foreach (\App\Support\Navigation::panel() as $item)
                    <a href="{{ url($item['url']) }}" @class(['flex items-center gap-3 rounded-md px-3 py-2.5 text-[0.95rem]', 'bg-brand-50 text-brand font-medium' => \App\Support\Navigation::isActive($item['match']), 'hover:bg-line/50' => ! \App\Support\Navigation::isActive($item['match'])])>
                        <x-layouts.icon :name="$item['icon']" /> {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </aside>
        <main id="icerik" class="min-w-0 flex-1">{{ $slot }}</main>
    </div>
    <nav class="fixed inset-x-0 bottom-0 z-40 flex overflow-x-auto border-t border-line bg-surface lg:hidden" aria-label="{{ __('Alt sekmeler') }}">
        @foreach (\App\Support\Navigation::panel() as $item)
            <a href="{{ url($item['url']) }}" @class(['flex min-h-14 min-w-[4.75rem] flex-1 flex-col items-center justify-center gap-0.5 px-2 text-[11px]', 'text-brand font-medium' => \App\Support\Navigation::isActive($item['match']), 'text-muted' => ! \App\Support\Navigation::isActive($item['match'])])>
                <x-layouts.icon :name="$item['icon']" /> {{ $item['label'] }}
            </a>
        @endforeach
    </nav>
</x-layouts.base>
