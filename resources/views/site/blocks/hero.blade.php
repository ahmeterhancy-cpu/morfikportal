<section class="border-b border-line bg-surface">
    <div class="container-page grid gap-8 py-16 md:py-24 lg:grid-cols-5">
        <div class="lg:col-span-3">
            <p class="text-sm font-medium text-accent">{{ setting('site.name') }}</p>
            <h1 class="mt-3 text-4xl leading-tight md:text-5xl">{{ $block->title }}</h1>
            @if (! empty($block->settings['subtitle']))<p class="mt-5 max-w-xl text-lg text-muted">{{ $block->settings['subtitle'] }}</p>@endif
            <div class="mt-8 flex flex-wrap gap-3">
                <x-ui.button :href="site_link($block->settings['cta_url'] ?? '/egitimler')" size="lg">{{ __($block->settings['cta_label'] ?? 'Eğitimleri keşfet') }}</x-ui.button>
                @if (feature('appointments'))<x-ui.button :href="url('/danismanlik')" variant="secondary" size="lg">{{ __('Danışmanlık') }}</x-ui.button>@endif
            </div>
        </div>
    </div>
</section>
