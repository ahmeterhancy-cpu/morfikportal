<x-layouts.panel :title="__('Panelim')">
    <h1 class="text-3xl">{{ __('Merhaba, :name', ['name' => \Illuminate\Support\Str::before($user->name, ' ')]) }}</h1>
    @if (session('status'))<x-ui.alert tone="success" class="mt-4">{{ session('status') }}</x-ui.alert>@endif
    <div class="mt-6 grid gap-4 sm:grid-cols-2">
        <x-ui.card :href="url('/panel/egitimlerim')"><p class="text-sm text-muted">{{ __('Eğitimlerim') }}</p><p class="mt-1 text-3xl font-semibold">{{ $enrollmentCount }}</p></x-ui.card>
        <x-ui.card :href="url('/panel/siparislerim')"><p class="text-sm text-muted">{{ __('Siparişlerim') }}</p><p class="mt-1 text-3xl font-semibold">{{ $orderCount }}</p></x-ui.card>
    </div>
</x-layouts.panel>
