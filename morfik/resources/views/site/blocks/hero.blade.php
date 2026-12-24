@php
    // Açık, tarih aralığında ve modülü açık slaytlar (Yönetim › Ana Sayfa › Slaytlar)
    $slides = collect(\App\Services\Content\HeroSlides::visible((array) ($block->settings['slides'] ?? [])));
    $interval = isset($block->settings['interval']) ? max(0, (int) $block->settings['interval']) * 1000 : 6500;
    if ($slides->isEmpty()) {
        $slides = collect([['title' => $block->title, 'text' => $block->settings['subtitle'] ?? null, 'cta_label' => $block->settings['cta_label'] ?? 'Eğitimleri keşfet', 'cta_url' => $block->settings['cta_url'] ?? '/egitimler', 'image' => null]]);
    }
@endphp
<section class="relative isolate overflow-hidden bg-ink text-white" aria-roledescription="carousel" aria-label="{{ __('Öne çıkanlar') }}"
    x-data="{ i: 0, n: {{ $slides->count() }}, timer: null, reduce: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        go(k) { this.i = (k + this.n) % this.n },
        start() { if (this.n > 1 && !this.reduce && {{ $interval }} > 0) this.timer = setInterval(() => this.go(this.i + 1), {{ $interval }}) },
        stop() { clearInterval(this.timer) } }"
    x-init="start()" x-on:mouseenter="stop()" x-on:mouseleave="start()" x-on:focusin="stop()" x-on:focusout="start()"
    x-on:keydown.arrow-left="go(i - 1)" x-on:keydown.arrow-right="go(i + 1)">
    <div class="grid">
        @foreach ($slides as $k => $slide)
            {{-- Betik yüklenmeden önce de yalnız ilk slayt görünür (sunucu tarafı başlangıç durumu) --}}
            <div @class(['relative col-start-1 row-start-1 flex min-h-[30rem] items-center transition-opacity duration-700 motion-reduce:transition-none md:min-h-[34rem]', 'pointer-events-none opacity-0' => $k > 0])
                role="group" aria-roledescription="slide" aria-label="{{ ($k + 1).' / '.$slides->count() }}" @if ($k > 0) aria-hidden="true" inert @endif
                :class="{ 'pointer-events-none opacity-0': i !== {{ $k }} }" :aria-hidden="i !== {{ $k }}" :inert="i !== {{ $k }}">
                @if (! empty($slide['image']) && upload_url($slide['image']))
                    <img src="{{ upload_url($slide['image']) }}" alt="{{ $slide['image_alt'] ?? '' }}" @if ($k > 0) loading="lazy" @endif class="absolute inset-0 -z-10 size-full object-cover">
                @endif
                {{-- Okunurluk: yazının durduğu sol taraf koyu, fotoğraf sağda görünür; mobilde tüm alan koyulaşır --}}
                <div class="absolute inset-0 -z-10 bg-gradient-to-r from-ink/90 via-ink/75 to-ink/25 max-md:from-ink/85 max-md:via-ink/80 max-md:to-ink/70"></div>
                <div class="container-page py-16">
                    {{-- Geçişte yazılar üst üste binmesin: eskisi hemen söner, yenisi fotoğraf oturunca gelir --}}
                    <div @class(['max-w-2xl transition-opacity duration-300 motion-reduce:transition-none [text-shadow:0_1px_14px_rgb(0_0_0/0.45)]', 'opacity-0' => $k > 0])
                        :class="{ 'opacity-0 delay-0': i !== {{ $k }}, 'delay-300': i === {{ $k }} }">
                        @if (! empty($slide['eyebrow']))<p class="text-sm font-semibold uppercase tracking-wide text-white">{{ $slide['eyebrow'] }}</p>@endif
                        @if ($k === 0)<h1 class="mt-3 text-4xl leading-tight text-white md:text-6xl">{{ $slide['title'] }}</h1>@else<h2 class="mt-3 text-4xl leading-tight text-white md:text-6xl">{{ $slide['title'] }}</h2>@endif
                        @if (! empty($slide['text']))<p class="mt-5 max-w-xl text-lg text-white md:text-xl">{{ $slide['text'] }}</p>@endif
                        <div class="mt-8 flex flex-wrap gap-3">
                            @if (! empty($slide['cta_label']))<a href="{{ site_link($slide['cta_url'] ?? '/egitimler') }}" class="inline-flex h-12 items-center rounded-md bg-white px-6 font-medium text-ink transition-colors hover:bg-paper">{{ __($slide['cta_label']) }}</a>@endif
                            @if ($k === 0 && feature('appointments'))<a href="{{ url('/danismanlik') }}" class="inline-flex h-12 items-center rounded-md border border-white/70 px-6 font-medium text-white transition-colors hover:bg-white/10">{{ __('Danışmanlık') }}</a>@endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($slides->count() > 1)
        <div class="container-page pointer-events-none absolute inset-x-0 bottom-0 flex items-center justify-between gap-4 pb-6">
            <div class="pointer-events-auto flex gap-2" role="tablist" aria-label="{{ __('Slayt seç') }}">
                @foreach ($slides as $k => $slide)
                    <button type="button" role="tab" class="h-2.5 rounded-full transition-all" :class="i === {{ $k }} ? 'w-8 bg-white' : 'w-2.5 bg-white/50 hover:bg-white/80'" x-on:click="go({{ $k }})" :aria-selected="i === {{ $k }}" aria-label="{{ __('Slayt :n', ['n' => $k + 1]) }}"></button>
                @endforeach
            </div>
            <div class="pointer-events-auto flex gap-2">
                <button type="button" class="grid size-11 place-items-center rounded-md border border-white/60 text-white hover:bg-white/15" x-on:click="go(i - 1)" aria-label="{{ __('Önceki slayt') }}"><svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 5l-5 5 5 5"/></svg></button>
                <button type="button" class="grid size-11 place-items-center rounded-md border border-white/60 text-white hover:bg-white/15" x-on:click="go(i + 1)" aria-label="{{ __('Sonraki slayt') }}"><svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M8 5l5 5-5 5"/></svg></button>
            </div>
        </div>
        <p class="sr-only" aria-live="polite" x-text="(i + 1) + ' / ' + n"></p>
    @endif
</section>
