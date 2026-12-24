@props(['title' => null, 'description' => null, 'noindex' => false, 'image' => null])
@php
    $wa = preg_replace('/\D/', '', (string) setting('contact.whatsapp'));
@endphp
<x-layouts.base :title="$title" :description="$description" :noindex="$noindex" :image="$image" class="pb-16 lg:pb-0">
    <x-slot:head>{{ $head ?? '' }}</x-slot:head>

    <x-site.announcement-bar />

    <header class="sticky top-0 z-40 border-b border-line bg-paper/95 backdrop-blur" x-data="{ open: false }" x-on:keydown.escape.window="open = false">
        <div class="container-page flex h-[4.5rem] items-center justify-between gap-6 sm:h-20 xl:gap-4">
            <a href="{{ url('/') }}" class="shrink-0"><x-ui.logo class="xl:h-14" /></a>

            <nav class="hidden xl:flex items-center" aria-label="{{ __('Ana menü') }}">
                @foreach (\App\Support\Navigation::site() as $item)
                    <a href="{{ url($item['url']) }}" @class(['rounded-md px-2 py-2 text-[0.9rem] whitespace-nowrap hover:bg-brand-50', 'text-brand font-medium' => \App\Support\Navigation::isActive($item['match'])])>{{ $item['label'] }}</a>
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
                        <a href="{{ url('/giris') }}" class="whitespace-nowrap px-2 py-2 text-[0.9rem] hover:text-brand">{{ __('Giriş yap') }}</a>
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

    @php
        // "[Telefon]" gibi doldurulmamış yer tutucular gösterilmez; panelden girilince görünür.
        $real = fn (string $k) => preg_match('/^\[.*\]$/s', $v = trim((string) setting($k))) ? '' : $v;
        $phone = $real('contact.phone');
        $email = $real('contact.email');
        $address = $real('contact.address');
        $socials = collect(['instagram' => 'Instagram', 'youtube' => 'YouTube', 'x' => 'X', 'facebook' => 'Facebook'])
            ->map(fn ($label, $k) => ['label' => $label, 'icon' => $k === 'x' ? 'xlogo' : $k, 'url' => $real('social.'.$k)])
            ->filter(fn ($s) => $s['url'] !== '');
        $account = auth()->check()
            ? [['label' => __('Panelim'), 'url' => '/panel'], ['label' => __('Eğitimlerim'), 'url' => '/panel/egitimlerim'], ['label' => __('Siparişlerim'), 'url' => '/panel/siparislerim'], ['label' => __('Sepet'), 'url' => '/sepet']]
            : array_values(array_filter([['label' => __('Giriş yap'), 'url' => '/giris'], \Illuminate\Support\Facades\Route::has('register') ? ['label' => __('Kayıt ol'), 'url' => '/kayit'] : null, ['label' => __('Sepet'), 'url' => '/sepet']]));
    @endphp
    <footer class="mt-16 bg-surface">
        {{-- Çağrı şeridi --}}
        <div class="border-y border-brand-100 bg-brand-50">
            <div class="container-page flex flex-col gap-5 py-8 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-2xl font-semibold text-ink">{{ setting('site.tagline', __('Kendine yeni bir kapı aç.')) }}</p>
                    <p class="mt-1 text-muted">{{ __('Online kurslar, yüz yüze etkinlikler ve bireysel danışmanlıkla kendi yolunu bul.') }}</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ url('/egitimler') }}" class="inline-flex h-11 items-center rounded-md bg-brand px-5 font-medium text-white transition-colors hover:bg-brand-700">{{ __('Eğitimleri keşfet') }}</a>
                    <a href="{{ url('/iletisim') }}" class="inline-flex h-11 items-center rounded-md border border-brand px-5 font-medium text-brand transition-colors hover:bg-white">{{ __('Bize ulaşın') }}</a>
                </div>
            </div>
        </div>

        <div class="container-page grid gap-10 py-12 sm:grid-cols-2 lg:grid-cols-12">
            <div class="sm:col-span-2 lg:col-span-4">
                <a href="{{ url('/') }}" class="inline-block"><x-ui.logo size="lg" /></a>
                @if ($footerText = $real('site.footer_text'))<p class="mt-4 max-w-sm text-sm text-muted">{{ $footerText }}</p>@endif
                @if ($phone || $email || $address)
                    <ul class="mt-6 space-y-3 text-sm text-muted">
                        @if ($phone)<li><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="inline-flex items-center gap-2.5 hover:text-brand"><x-layouts.icon name="phone" class="size-4 shrink-0 text-brand" />{{ $phone }}</a></li>@endif
                        @if ($email)<li><a href="mailto:{{ $email }}" class="inline-flex items-center gap-2.5 break-all hover:text-brand"><x-layouts.icon name="mail" class="size-4 shrink-0 text-brand" />{{ $email }}</a></li>@endif
                        @if ($address)<li class="flex items-start gap-2.5"><x-layouts.icon name="pin" class="mt-0.5 size-4 shrink-0 text-brand" /><span>{{ $address }}</span></li>@endif
                    </ul>
                @endif
                @if ($socials->isNotEmpty())
                    <ul class="mt-6 flex gap-2" aria-label="{{ __('Sosyal medya') }}">
                        @foreach ($socials as $s)
                            <li><a href="{{ $s['url'] }}" target="_blank" rel="noopener" class="grid size-10 place-items-center rounded-md border border-line text-muted transition-colors hover:border-brand hover:text-brand" aria-label="{{ $s['label'] }}"><x-layouts.icon :name="$s['icon']" class="size-5" /></a></li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <nav class="lg:col-span-3" aria-label="{{ __('Keşfet') }}">
                <p class="mb-4 text-sm font-semibold text-ink">{{ __('Keşfet') }}</p>
                <ul class="grid grid-cols-2 gap-x-4 gap-y-2.5 text-sm text-muted lg:grid-cols-1">
                    @foreach (array_merge(\App\Support\Navigation::site(), \App\Support\Navigation::footerExtra()) as $item)
                        <li><a class="hover:text-brand" href="{{ url($item['url']) }}">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
            <nav class="lg:col-span-2" aria-label="{{ __('Hesabım') }}">
                <p class="mb-4 text-sm font-semibold text-ink">{{ __('Hesabım') }}</p>
                <ul class="space-y-2.5 text-sm text-muted">
                    @foreach ($account as $item)
                        <li><a class="hover:text-brand" href="{{ url($item['url']) }}">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
            <nav class="lg:col-span-3" aria-label="{{ __('Yasal') }}">
                <p class="mb-4 text-sm font-semibold text-ink">{{ __('Yasal') }}</p>
                <ul class="space-y-2.5 text-sm text-muted">
                    @foreach (\App\Support\Navigation::footerLegal() as $item)
                        <li><a class="hover:text-brand" href="{{ url($item['url']) }}">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
                @php($methods = array_filter([setting('payment.card_enabled', true) ? __('kart') : null, setting('payment.bank_transfer_enabled', true) ? __('havale/EFT') : null]))
                <p class="mt-6 flex items-start gap-2 text-sm text-muted"><x-layouts.icon name="shield" class="mt-0.5 size-4 shrink-0 text-brand" /><span>@if ($methods){{ __('Güvenli ödeme: :methods.', ['methods' => implode(' '.__('veya').' ', $methods)]) }} @endif{{ __('Fiyatlara KDV dahildir.') }}</span></p>
            </nav>
        </div>

        <div class="border-t border-line">
            <div class="container-page flex flex-col gap-3 py-5 text-xs text-muted sm:flex-row sm:items-center sm:justify-between">
                <p>© {{ now()->year }} {{ setting('company.title', 'Morfik Portal') }}. {{ __('Tüm hakları saklıdır.') }}</p>
                <a href="#icerik" class="inline-flex items-center gap-1.5 hover:text-brand">{{ __('Başa dön') }}<x-layouts.icon name="arrow-up" class="size-3.5" /></a>
            </div>
        </div>
    </footer>

    <x-site.consent />

    @if (strlen($wa) >= 10)
        <a href="{{ wa_link($wa) }}" target="_blank" rel="noopener" class="fixed bottom-20 right-4 z-30 grid size-12 place-items-center rounded-full bg-[#187a3d] text-white shadow-pop lg:bottom-6 lg:right-6" aria-label="{{ __('WhatsApp ile yazın') }}">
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
