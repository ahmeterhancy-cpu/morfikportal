<x-layouts.admin :title="__('Site Metinleri')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <p class="mb-4 max-w-2xl text-sm text-muted">{{ __('Sitedeki sabit metinleri buradan değiştirebilirsiniz. Alanı boşaltıp kaydederseniz varsayılan metne dönülür.') }}</p>
    <form method="GET" class="mb-5 flex flex-wrap gap-2"><div class="w-64"><x-ui.input name="q" :value="$q" :placeholder="__('Metin ara…')" aria-label="{{ __('Ara') }}" /></div><div class="w-56"><x-ui.select name="bolum" aria-label="{{ __('Bölüm') }}" :value="$area" :options="$areas->mapWithKeys(fn ($a) => [$a => $a])->all()" :placeholder="__('Tüm bölümler')" /></div><x-ui.button type="submit" variant="secondary">{{ __('Filtrele') }}</x-ui.button></form>
    <div class="max-w-4xl space-y-3">
        @forelse ($items as $item)
            <x-ui.card padding="p-4"><p class="text-xs text-muted">{{ $item['area'] }}</p>
                <form method="POST" action="{{ route('admin.texts.update') }}" class="mt-1 space-y-2">@csrf<input type="hidden" name="key" value="{{ $item['key'] }}">
                    <textarea name="value" rows="{{ min(5, max(1, (int) ceil(mb_strlen($item['key']) / 90))) }}" class="block w-full rounded-md border border-line-strong px-3 py-2 text-sm" aria-label="{{ $item['key'] }}" placeholder="{{ $item['key'] }}">{{ $overrides[$item['key']] ?? '' }}</textarea>
                    <div class="flex items-center gap-3"><x-ui.button type="submit" size="sm" variant="secondary">{{ __('Kaydet') }}</x-ui.button>@if (isset($overrides[$item['key']]))<x-ui.badge tone="accent">{{ __('Değiştirildi') }}</x-ui.badge>@endif<span class="truncate text-xs text-muted">{{ __('Varsayılan') }}: {{ \Illuminate\Support\Str::limit($item['key'], 70) }}</span></div></form></x-ui.card>
        @empty<x-ui.empty :title="__('Metin bulunamadı')" />@endforelse
        <div class="flex items-center justify-between pt-2 text-sm"><span class="text-muted">{{ __(':n metin', ['n' => $total]) }}</span><span class="flex gap-3">@if ($page > 1)<a class="text-brand underline" href="{{ request()->fullUrlWithQuery(['sayfa' => $page - 1]) }}">← {{ __('Önceki') }}</a>@endif @if ($page * $perPage < $total)<a class="text-brand underline" href="{{ request()->fullUrlWithQuery(['sayfa' => $page + 1]) }}">{{ __('Sonraki') }} →</a>@endif</span></div>
    </div>
</x-layouts.admin>
