@php
    $slides = collect($block->settings['slides'] ?? [])->filter(fn ($s) => filled($s['title'] ?? null) && (empty($s['feature']) || feature($s['feature'])))->values();
    if ($slides->isEmpty()) {
        $slides = collect([['title' => $block->title, 'text' => $block->settings['subtitle'] ?? null, 'cta_label' => $block->settings['cta_label'] ?? 'Eğitimleri keşfet', 'cta_url' => $block->settings['cta_url'] ?? '/egitimler', 'image' => null]]);
    }
@endphp
<section class="border-b border-line bg-surface" aria-roledescription="carousel" aria-label="{{ __('Öne çıkanlar') }}"
    x-data="{ i: 0, n: {{ $slides->count() }}, timer: null, reduce: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        go(k) { this.i = (k + this.n) % this.n },
        start() { if (this.n > 1 && !this.reduce) this.timer = setInterval(() => this.go(this.i + 1), 6500) },
        stop() { clearInterval(this.timer) } }"
    x-init="start()" x-on:mouseenter="stop()" x-on:mouseleave="start()" x-on:focusin="stop()" x-on:focusout="start()">
    <div class="container-page relative">
        @foreach ($slides as $k => $slide)
            <div class="grid items-center gap-8 py-10 md:py-16 lg:grid-cols-2 lg:gap-14" role="group" aria-roledescription="slide" aria-label="{{ ($k + 1).' / '.$slides->count() }}"
                x-show="i === {{ $k }}" @if ($k > 0) x-cloak @endif x-transition.opacity.duration.400ms :aria-hidden="i !== {{ $k }}">
                <div class="order-2 lg:order-1">
                    @if (! empty($slide['eyebrow']))<p class="text-sm font-medium text-accent">{{ $slide['eyebrow'] }}</p>@endif
                    @if ($k === 0)<h1 class="mt-2 text-3xl leading-tight md:text-5xl">{{ $slide['title'] }}</h1>@else<h2 class="mt-2 text-3xl leading-tight md:text-5xl">{{ $slide['title'] }}</h2>@endif
                    @if (! empty($slide['text']))<p class="mt-4 max-w-xl text-lg text-muted">{{ $slide['text'] }}</p>@endif
                    <div class="mt-7 flex flex-wrap gap-3">
                        @if (! empty($slide['cta_label']))<x-ui.button :href="site_link($slide['cta_url'] ?? '/egitimler')" size="lg" x-bind:tabindex="i === {{ $k }} ? 0 : -1">{{ __($slide['cta_label']) }}</x-ui.button>@endif
                        @if ($k === 0 && feature('appointments'))<x-ui.button :href="url('/danismanlik')" variant="secondary" size="lg" x-bind:tabindex="i === {{ $k }} ? 0 : -1">{{ __('Danışmanlık') }}</x-ui.button>@endif
                    </div>
                </div>
                <div class="order-1 lg:order-2">
                    @if (! empty($slide['image']) && upload_url($slide['image']))
                        <img src="{{ upload_url($slide['image']) }}" alt="{{ $slide['image_alt'] ?? '' }}" @if ($k > 0) loading="lazy" @endif class="aspect-[4/3] w-full rounded-lg object-cover shadow-card lg:aspect-[5/4]">
                    @else
                        <div class="aspect-[4/3] w-full rounded-lg bg-brand-50 lg:aspect-[5/4]"></div>
                    @endif
                </div>
            </div>
        @endforeach

        @if ($slides->count() > 1)
            <div class="flex items-center justify-between gap-4 pb-6">
                <div class="flex gap-2" role="tablist" aria-label="{{ __('Slayt seç') }}">
                    @foreach ($slides as $k => $slide)
                        <button type="button" role="tab" class="size-2.5 rounded-full transition-colors" :class="i === {{ $k }} ? 'bg-brand w-6' : 'bg-line-strong hover:bg-muted'" x-on:click="go({{ $k }})" :aria-selected="i === {{ $k }}" aria-label="{{ __('Slayt :n', ['n' => $k + 1]) }}"></button>
                    @endforeach
                </div>
                <div class="flex gap-2">
                    <button type="button" class="grid size-10 place-items-center rounded-md border border-line-strong hover:border-ink" x-on:click="go(i - 1)" aria-label="{{ __('Önceki slayt') }}"><svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 5l-5 5 5 5"/></svg></button>
                    <button type="button" class="grid size-10 place-items-center rounded-md border border-line-strong hover:border-ink" x-on:click="go(i + 1)" aria-label="{{ __('Sonraki slayt') }}"><svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 5l5 5-5 5"/></svg></button>
                </div>
            </div>
            <p class="sr-only" aria-live="polite" x-text="(i + 1) + ' / ' + n"></p>
        @endif
    </div>
</section>
