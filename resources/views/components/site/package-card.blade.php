{{-- Danışmanlık paketi kartı (danışmanlık sayfaları ve eğitmen profili). --}}
@props(['package', 'heading' => 'h2'])
<x-ui.card padding="p-0" {{ $attributes->merge(['class' => 'flex flex-col overflow-hidden']) }}>
    @if ($package->image_path)<img src="{{ upload_url($package->image_path) }}" alt="" loading="lazy" width="1200" height="800" class="aspect-[3/2] w-full object-cover">@endif
    <div class="flex flex-1 flex-col p-5">
        <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-brand"><x-layouts.icon :name="$package->cities() ? 'pin' : 'calendar'" class="size-3.5" />{{ $package->deliveryText() }}</p>
        <{{ $heading }} class="mt-2 text-xl">{{ $package->title }}</{{ $heading }}>
        <p class="mt-1 text-sm text-muted">{{ $package->sessions_count > 1 ? __(':n görüşme', ['n' => $package->sessions_count]) : __('Tek seans') }} · {{ __(':m dk', ['m' => $package->duration_minutes]) }} · {{ __(':d gün geçerli', ['d' => $package->validity_days]) }}</p>
        @if ($package->description)<p class="mt-3 text-[0.95rem]">{{ $package->description }}</p>@endif
        @if ($package->session_plan)
            <ol class="mt-4 space-y-1.5 border-l-2 border-brand-100 pl-4 text-sm">
                @foreach ($package->session_plan as $n => $step)<li><span class="font-medium text-brand">{{ __(':n. görüşme', ['n' => $n + 1]) }}</span> · {{ $step }}</li>@endforeach
            </ol>
        @endif
        <div class="mt-auto space-y-3 pt-5"><x-ui.price :amount="$package->price" class="text-xl" /><x-site.buy-button type="consulting_package" :id="$package->id" /></div>
    </div>
</x-ui.card>
