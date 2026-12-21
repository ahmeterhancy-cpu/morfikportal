@props(['title' => null, 'description' => null, 'noindex' => false, 'image' => null])
@php
    $wa = preg_replace('/\D/', '', (string) setting('contact.whatsapp'));
@endphp
<x-layouts.base :title="$title" :description="$description" :noindex="$noindex" :image="$image" class="pb-16 lg:pb-0">
    <x-slot:head>{{ $head ?? '' }}</x-slot:head>

    <header class="sticky top-0 z-40 border-b border-line bg-paper/95 backdrop-blur" x-data="{ open: false }" x-on:keydown.escape.window="open = false">
        <div class="container-page flex h-16 items-center justify-between gap-6">
            <a href="{{ url('/') }}" aria-label="{{ setting('site.name') }}"><x-ui.logo /></a>

            <nav class="hidden xl:flex items-center gap-1" aria-label="{{ __('Ana menü') }}">
                @foreach (\App\Support\Navigation::site() as $item)
                    <a href="{{ url($item['url']) }}" @class(['rounded-md px-3 py-2 text-[0.95rem] whitespace-nowrap hover:bg-brand-50', 'text-brand font-medium' => \App\Support\Navigation::isActive($item['match'])])>{{ $item['label'] }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ url('/sepet') }}" class="relative hidden xl:grid size-10 place-items-center rounded-md hover:bg-brand-50" aria-label="{{ __('Sepet') }}">
                    <x-layouts.icon name="cart" />
                    @if (($cartCount ?? 0) > 0)<span class="absolute -right-0.5 -top-0.5 grid min-w-5 h-5 place-items-center rounded-full bg-accent px-1 text-[11px] font-semibold text-white">{{ $cartCount }}</span>@endif
                </a>
                <div class="hidden xl:flex items-center gap-2">
                    @auth
                        <x-ui.button :href="url('/panel')" variant="secondary" size="sm">{{ __('Panelim') }}</x-ui.button>
                    @else
                        <a href="{{ url('/giris') }}" class="whitespace-nowrap px-3 py-2 text-[0.95rem] hover:text-brand">{{ __('Giriş yap') }}</a>
                        <x-ui.button :href="url('/kayit')" size="sm">{{ __('Kayıt ol') }}</x-ui.button>
                    @endauth
                </div>
                <button type="button" class="xl:hidden grid size-11 place-items-center rounded-md hover:bg-brand-50" x-on:click="open = !open" :aria-expanded="open" aria-label="{{ __('Menü') }}">
                    <x-layouts.icon name="menu" x-show="!open" /><x-layouts.icon name="x" x-show="open" x-cloak />
                </button>
            </div>
        </div>

        <div x-show="open" x-cloak x-collapse class="xl:hidden border-t border-line bg-paper">
            <nav class="container-page flex flex-col py-3" aria-label="{{ __('Mobil menü') }}">
                @foreach (\App\Support\Navigation::site() as $item)
                    <a href="{{ url($item['url']) }}" class="rounded-md px-2 py-3 text-base hover:bg-brand-50 @if(\App\Support\Navigation::isActive($item['match'])) text-brand font-medium @endif">{{ $item['label'] }}</a>
                @endforeach
                <div class="mt-3 flex gap-2 border-t border-line pt-4">
                    @auth
                        <x-ui.button :href="url('/panel')" class="flex-1">{{ __('Panelim') }}</x-ui.button>
                    @else
                        <x-ui.button :href="url('/giris')" variant="secondary" class="flex-1">{{ __('Giriş yap') }}</x-ui.button>
                        <x-ui.button :href="url('/kayit')" class="flex-1">{{ __('Kayıt ol') }}</x-ui.button>
                    @endauth
                </div>
            </nav>
        </div>
    </header>

    <main id="icerik" class="flex-1">{{ $slot }}</main>

    <footer class="mt-16 border-t border-line bg-surface">
        <div class="container-page grid gap-10 py-12 md:grid-cols-4">
            <div class="md:col-span-2">
                <x-ui.logo />
                <p class="mt-4 max-w-sm text-sm text-muted">{{ __('Online kurslar, yüz yüze etkinlikler ve bireysel danışmanlık.') }}</p>
            </div>
            <nav aria-label="{{ __('Site') }}">
                <p class="mb-3 text-sm font-semibold">{{ __('Keşfet') }}</p>
                <ul class="space-y-2 text-sm text-muted">
                    @foreach (\App\Support\Navigation::site() as $item)
                        <li><a class="hover:text-ink" href="{{ url($item['url']) }}">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
            <nav aria-label="{{ __('Yasal') }}">
                <p class="mb-3 text-sm font-semibold">{{ __('Yasal') }}</p>
                <ul class="space-y-2 text-sm text-muted">
                    @foreach (\App\Support\Navigation::footerLegal() as $item)
                        <li><a class="hover:text-ink" href="{{ url($item['url']) }}">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        </div>
        <div class="border-t border-line">
            <p class="container-page py-5 text-xs text-muted">© {{ now()->year }} {{ setting('company.title', 'Morfik Portal') }}. {{ __('Tüm hakları saklıdır.') }}</p>
        </div>
    </footer>

    <x-site.consent />

    @if (strlen($wa) >= 10)
        <a href="{{ wa_link($wa) }}" target="_blank" rel="noopener" class="fixed bottom-20 right-4 z-30 grid size-12 place-items-center rounded-full bg-[#1f8f4a] text-white shadow-pop lg:bottom-6 lg:right-6" aria-label="{{ __('WhatsApp ile yazın') }}">
            <x-layouts.icon name="whatsapp" class="size-6" />
        </a>
    @endif

    <nav class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-4 border-t border-line bg-surface lg:hidden" aria-label="{{ __('Alt sekmeler') }}">
        @foreach (\App\Support\Navigation::mobileTabs() as $tab)
            <a href="{{ url($tab['url']) }}" @class(['flex min-h-14 flex-col items-center justify-center gap-0.5 text-[11px]', 'text-brand font-medium' => \App\Support\Navigation::isActive($tab['match']), 'text-muted' => ! \App\Support\Navigation::isActive($tab['match'])])>
                <x-layouts.icon :name="$tab['icon']" /> {{ $tab['label'] }}
            </a>
        @endforeach
    </nav>
</x-layouts.base>
