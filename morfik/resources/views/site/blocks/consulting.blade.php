@if (feature('appointments'))
<section class="container-page pt-14">
    <div class="rounded-lg bg-brand p-8 text-white md:p-12">
        <h2 class="text-2xl text-white md:text-3xl">{{ $block->title }}</h2>
        @if (! empty($block->settings['text']))<p class="mt-3 max-w-2xl text-brand-100">{{ $block->settings['text'] }}</p>@endif
        <x-ui.button :href="url('/danismanlik')" variant="secondary" class="mt-6">{{ __('Paketleri incele') }}</x-ui.button>
    </div>
</section>
@endif
