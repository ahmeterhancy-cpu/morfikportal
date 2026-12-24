<x-layouts.admin :title="__('Bülten aboneleri')" :subtitle="__(':n aktif abone', ['n' => $counts['aktif']])">
    <x-slot:actions><x-ui.button :href="route('admin.newsletter.export', request()->only(['durum', 'q']))" variant="secondary" size="sm"><x-layouts.icon name="download" class="size-4" />{{ __('CSV') }}</x-ui.button></x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    @include('admin.community._tabs', ['param' => 'durum', 'current' => $durum, 'counts' => $counts, 'tabs' => ['aktif' => __('Aktif'), 'ayrilan' => __('Ayrılan'), 'tumu' => __('Tümü')]])

    <form method="GET" class="mt-4 flex flex-wrap gap-2">
        <input type="hidden" name="durum" value="{{ $durum }}">
        <div class="w-full sm:w-80"><x-ui.input name="q" type="search" :value="$q" :placeholder="__('E-posta ara')" aria-label="{{ __('Ara') }}" /></div>
        <x-ui.button type="submit" variant="secondary">{{ __('Ara') }}</x-ui.button>
    </form>

    <div class="mt-5 overflow-hidden rounded-lg border border-line bg-surface shadow-card">
        <ul class="divide-y divide-line">
            @forelse ($subscribers as $s)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 sm:px-5">
                    <span class="min-w-0 flex-1">
                        <span class="block break-all font-medium">{{ $s->email }}</span>
                        <span class="block text-xs text-muted">{{ __('Kayıt') }} {{ ($s->subscribed_at ?? $s->created_at)?->format('d.m.Y') }}@if ($s->unsubscribed_at) · {{ __('Ayrıldı') }} {{ $s->unsubscribed_at->format('d.m.Y') }}@endif</span>
                    </span>
                    <span class="flex items-center gap-3">
                        @if ($s->unsubscribed_at)<x-ui.badge>{{ __('Ayrıldı') }}</x-ui.badge>@else<x-ui.badge tone="success">{{ __('Aktif') }}</x-ui.badge>@endif
                        <form method="POST" action="{{ route('admin.newsletter.update', $s) }}">@csrf @method('PUT')<input type="hidden" name="unsubscribed" value="{{ $s->unsubscribed_at ? 0 : 1 }}"><button class="text-sm text-brand hover:underline">{{ $s->unsubscribed_at ? __('Geri ekle') : __('Listeden çıkar') }}</button></form>
                        <form method="POST" action="{{ route('admin.newsletter.destroy', $s) }}" onsubmit="return confirm(@js(__('Abone kaydı silinsin mi?')))">@csrf @method('DELETE')<button class="text-sm text-danger hover:underline">{{ __('Sil') }}</button></form>
                    </span>
                </li>
            @empty
                <li class="p-6"><x-ui.empty :title="__('Abone yok')" /></li>
            @endforelse
        </ul>
    </div>
    <div class="mt-6">{{ $subscribers->links() }}</div>
</x-layouts.admin>
