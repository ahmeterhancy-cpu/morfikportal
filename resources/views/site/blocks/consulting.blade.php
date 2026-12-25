@if (feature('appointments'))
<section class="container-page pt-14">
    <div class="rounded-lg bg-brand p-8 text-white md:p-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="max-w-2xl">
                <h2 class="text-2xl text-white md:text-3xl">{{ $block->title }}</h2>
                @if (! empty($block->settings['text']))<p class="mt-3 text-brand-100">{{ $block->settings['text'] }}</p>@endif
            </div>
            <x-ui.button :href="url('/danismanlik')" variant="secondary">{{ __('Tüm paketler') }}</x-ui.button>
        </div>

        @if (($packages ?? collect())->isNotEmpty())
            <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($packages as $package)
                    <article class="flex flex-col overflow-hidden rounded-lg bg-surface text-ink shadow-card">
                        @if ($package->image_path)<img src="{{ upload_url($package->image_path) }}" alt="" loading="lazy" width="1200" height="800" class="aspect-[3/2] w-full object-cover">@endif
                        <div class="flex flex-1 flex-col p-5">
                            <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-brand"><x-layouts.icon :name="$package->cities() ? 'pin' : 'calendar'" class="size-3.5" />{{ $package->deliveryText() }}</p>
                            <h3 class="mt-2 text-xl">{{ $package->title }}</h3>
                            <p class="mt-1 text-sm text-muted">{{ $package->sessions_count > 1 ? __(':n görüşme', ['n' => $package->sessions_count]) : __('Tek seans') }} · {{ __(':m dk', ['m' => $package->duration_minutes]) }}</p>
                            @if ($package->description)<p class="mt-3 line-clamp-3 text-[0.95rem]">{{ $package->description }}</p>@endif
                            <div class="mt-auto space-y-3 pt-5"><x-ui.price :amount="$package->price" class="text-xl" /><x-site.buy-button type="consulting_package" :id="$package->id" /></div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endif
