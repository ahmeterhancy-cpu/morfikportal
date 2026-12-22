@php
    $slides = collect($block->settings['slides'] ?? [])->filter(fn ($s) => filled($s['title'] ?? null) && (empty($s['feature']) || feature($s['feature'])))->values();
    if ($slides->isEmpty()) {
        $slides = collect([['title' => $block->title, 'text' => $block->settings['subtitle'] ?? null, 'cta_label' => $block->settings['cta_label'] ?? 'Eğitimleri keşfet', 'cta_url' => $block->settings['cta_url'] ?? '/egitimler', 'image' => null]]);
    }
    $embers = collect(range(1, 16))->map(fn ($k) => ['x' => (8 + (($k * 37) % 84)).'%', 's' => (3 + ($k % 4)).'px', 'd' => (5 + ($k % 5) * 1.3).'s', 'delay' => (($k * 0.7) % 6).'s', 'dx' => ((($k * 53) % 90) - 45).'px']);
@endphp
<section class="portal" aria-roledescription="carousel" aria-label="{{ __('Öne çıkanlar') }}"
    x-data="portalHero({ n: {{ $slides->count() }} })" :class="{ 'is-warp': warp, 'is-entering': entering }"
    x-on:keydown.arrow-left="go(i - 1)" x-on:keydown.arrow-right="go(i + 1)">
    <div class="portal-flash" aria-hidden="true"></div>
    <div class="container-page grid items-center gap-6 py-10 md:py-14 lg:grid-cols-2 lg:gap-10 lg:py-16">

        {{-- Metin --}}
        <div class="portal-copy order-2 lg:order-1">
            <p class="portal-num text-sm font-medium text-accent" aria-hidden="true"><span x-text="String(i + 1).padStart(2, '0')">01</span> / {{ str_pad($slides->count(), 2, '0', STR_PAD_LEFT) }}</p>
            <div class="mt-2 grid">
                @foreach ($slides as $k => $slide)
                    <div class="col-start-1 row-start-1 transition duration-700 motion-reduce:transition-none" role="group" aria-roledescription="slide" aria-label="{{ ($k + 1).' / '.$slides->count() }}"
                        :class="i === {{ $k }} ? 'opacity-100 translate-y-0 delay-200' : 'pointer-events-none translate-y-4 opacity-0'" :aria-hidden="i !== {{ $k }}" :inert="i !== {{ $k }}">
                        @if (! empty($slide['eyebrow']))<p class="text-sm font-medium text-muted">{{ $slide['eyebrow'] }}</p>@endif
                        @if ($k === 0)<h1 class="mt-2 text-4xl leading-[1.08] md:text-5xl lg:text-6xl">{{ $slide['title'] }}</h1>@else<h2 class="mt-2 text-4xl leading-[1.08] md:text-5xl lg:text-6xl">{{ $slide['title'] }}</h2>@endif
                        @if (! empty($slide['text']))<p class="mt-4 max-w-xl text-lg text-muted">{{ $slide['text'] }}</p>@endif
                        <div class="mt-7 flex flex-wrap items-center gap-3">
                            @if (! empty($slide['cta_label']))
                                @php($cta = site_link($slide['cta_url'] ?? '/egitimler'))
                                <a href="{{ $cta }}" x-on:click="enter($event, '{{ $cta }}')"
                                    class="group inline-flex h-12 items-center gap-2.5 rounded-md border border-brand bg-brand px-6 font-medium text-white transition-colors hover:bg-brand-700">
                                    {{ __('Kapıdan geç') }}: {{ __($slide['cta_label']) }}
                                    <svg class="size-5 transition-transform group-hover:translate-x-1" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                                </a>
                            @endif
                            @if ($k === 0 && feature('appointments'))<x-ui.button :href="url('/danismanlik')" variant="secondary" size="lg">{{ __('Danışmanlık') }}</x-ui.button>@endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($slides->count() > 1)
                <div class="mt-6 flex flex-wrap items-center gap-2" role="tablist" aria-label="{{ __('Kapı seç') }}">
                    @foreach ($slides as $k => $slide)
                        <button type="button" role="tab" class="portal-tab" x-on:click="go({{ $k }})" :aria-selected="i === {{ $k }}" aria-label="{{ __('Slayt :n', ['n' => $k + 1]) }}: {{ $slide['eyebrow'] ?? $slide['title'] }}">
                            <span class="portal-num text-xs opacity-70" aria-hidden="true">{{ str_pad($k + 1, 2, '0', STR_PAD_LEFT) }}</span><span class="hidden sm:inline" aria-hidden="true">{{ $slide['eyebrow'] ?? $slide['title'] }}</span>
                        </button>
                    @endforeach
                    <span class="ml-auto flex gap-2">
                        <button type="button" class="grid size-10 place-items-center rounded-md border border-line-strong hover:border-ink" x-on:click="go(i - 1)" aria-label="{{ __('Önceki slayt') }}"><svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 5l-5 5 5 5"/></svg></button>
                        <button type="button" class="grid size-10 place-items-center rounded-md border border-line-strong hover:border-ink" x-on:click="go(i + 1)" aria-label="{{ __('Sonraki slayt') }}"><svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 5l5 5-5 5"/></svg></button>
                    </span>
                </div>
                <p class="sr-only" aria-live="polite" x-text="(i + 1) + ' / ' + n"></p>
            @endif
        </div>

        {{-- Portal --}}
        <div class="order-1 lg:order-2" x-on:mouseenter="hover = true" x-on:mouseleave="hover = false; rest()" x-on:mousemove="tilt($event)">
            <div class="portal-stage" x-ref="stage" aria-hidden="false">
                @foreach ($embers as $e)<span class="portal-ember" aria-hidden="true" style="--x: {{ $e['x'] }}; --s: {{ $e['s'] }}; --d: {{ $e['d'] }}; --delay: {{ $e['delay'] }}; --dx: {{ $e['dx'] }}"></span>@endforeach
                <div class="portal-tilt">
                    <div class="portal-arch">
                        <span class="portal-keystone" aria-hidden="true"></span>
                        <div class="portal-vortex">
                            @foreach ($slides as $k => $slide)
                                @if (! empty($slide['image']) && upload_url($slide['image']))
                                    <img src="{{ upload_url($slide['image']) }}" alt="{{ $slide['image_alt'] ?? '' }}" class="portal-img" :class="{ 'is-active': i === {{ $k }} }" :aria-hidden="i !== {{ $k }}" @if ($k > 0) loading="lazy" @endif>
                                @endif
                            @endforeach
                            <span class="portal-tint" aria-hidden="true"></span>
                            <span class="portal-ring r1" aria-hidden="true"></span><span class="portal-ring r2" aria-hidden="true"></span><span class="portal-ring r3" aria-hidden="true"></span>
                            <span class="portal-arms k3" aria-hidden="true"></span><span class="portal-arms k2" aria-hidden="true"></span><span class="portal-arms k1" aria-hidden="true"></span>
                            <span class="portal-swirl a" aria-hidden="true"></span>
                            <span class="portal-swirl b" aria-hidden="true"></span>
                            <span class="portal-core" aria-hidden="true"></span>
                            <span class="portal-rim" aria-hidden="true"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
