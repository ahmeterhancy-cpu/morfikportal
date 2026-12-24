<x-layouts.admin :title="$snapshot->title" :subtitle="__('Arşiv · sürüm :v · :d', ['v' => $snapshot->version, 'd' => $snapshot->published_at?->format('d.m.Y H:i')])">
    <x-slot:actions><x-ui.button :href="route('admin.pages.edit', $page)" variant="secondary" size="sm">{{ __('Güncel metne dön') }}</x-ui.button></x-slot:actions>
    @include('admin.content._tabs')
    @if ($snapshot->note)<x-ui.alert tone="info" class="mb-4">{{ $snapshot->note }}</x-ui.alert>@endif
    <div class="max-w-3xl rounded-lg border border-line bg-surface p-6 shadow-card"><div class="prose-morfik">{!! $snapshot->body !!}</div></div>
    @if ($snapshot->publisher)<p class="mt-3 text-sm text-muted">{{ __('Yayımlayan: :n', ['n' => $snapshot->publisher->name]) }}</p>@endif
</x-layouts.admin>
