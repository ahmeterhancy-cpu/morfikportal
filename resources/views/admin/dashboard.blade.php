<x-layouts.admin :title="__('Gösterge Paneli')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <p class="text-muted">{{ __('Hoş geldiniz, :name.', ['name' => auth()->user()->name]) }}</p>
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @php($allowed = collect(\App\Support\Navigation::admin())->pluck('url'))
        @foreach (collect([[__('Online kurslar'), fn () => App\Models\Course::where('type', 'online')->count(), '/yonetim/kurslar'], [__('Etkinlikler'), fn () => App\Models\Course::where('type', 'in_person')->count(), '/yonetim/etkinlikler']])->filter(fn ($c) => $allowed->contains($c[2])) as [$label, $count, $href])
            <x-ui.card :href="url($href)"><p class="text-sm text-muted">{{ $label }}</p><p class="mt-1 text-3xl font-semibold">{{ $count() }}</p></x-ui.card>
        @endforeach
    </div>
</x-layouts.admin>
