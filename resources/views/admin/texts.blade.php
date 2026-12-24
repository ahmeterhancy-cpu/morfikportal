<x-layouts.admin :title="__('Site Metinleri')" :subtitle="__('Alanı boşaltıp kaydederseniz varsayılan metne dönülür.')">
    @include('admin.content._tabs')
    @if (session('status'))<x-ui.alert tone="success" class="mb-6">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->has('value') && ! session('failed_key'))<x-ui.alert tone="danger" class="mb-6">{{ $errors->first('value') }}</x-ui.alert>@endif

    <form method="GET" class="mb-6 flex flex-wrap items-end gap-2">
        <div class="w-full sm:w-72"><x-ui.input name="q" type="search" :value="$q" :placeholder="__('Metin ara…')" aria-label="{{ __('Ara') }}" /></div>
        <div class="w-full sm:w-56"><x-ui.select name="bolum" aria-label="{{ __('Bölüm') }}" :value="$area" :options="$areas->mapWithKeys(fn ($a) => [$a => $a])->all()" :placeholder="__('Tüm bölümler')" /></div>
        <label class="flex h-[2.625rem] items-center gap-2 text-sm"><input type="checkbox" name="degisen" value="1" @checked($onlyChanged) class="size-5 rounded border-line-strong text-brand"> {{ __('Yalnız değiştirilenler (:n)', ['n' => $changedCount]) }}</label>
        <x-ui.button type="submit" variant="secondary">{{ __('Filtrele') }}</x-ui.button>
        <span class="ml-auto self-center text-sm text-muted">{{ __(':n metin', ['n' => $total]) }}</span>
    </form>

    <div class="overflow-hidden rounded-lg border border-line bg-surface shadow-card">
        <div class="hidden grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)] gap-6 border-b border-line bg-paper/70 px-5 py-2.5 text-[0.72rem] font-semibold uppercase tracking-[0.06em] text-muted lg:grid">
            <span>{{ __('Varsayılan metin') }}</span><span>{{ __('Sitede görünecek metin') }}</span>
        </div>
        <ul class="divide-y divide-line">
            @forelse ($items as $item)
                @php($changed = isset($overrides[$item['key']]))
                <li class="grid gap-3 px-5 py-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)] lg:gap-6">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded bg-paper px-1.5 py-0.5 text-xs text-muted">{{ $item['area'] }}</span>
                            @if ($changed)<x-ui.badge tone="accent">{{ __('Değiştirildi') }}</x-ui.badge>@endif
                        </div>
                        <p class="mt-1.5 break-words text-sm text-ink/80">{{ $item['key'] }}</p>
                    </div>
                    <div class="min-w-0">
                        <form method="POST" action="{{ route('admin.texts.update') }}" class="flex items-start gap-2">@csrf
                            <input type="hidden" name="key" value="{{ $item['key'] }}">
                            <textarea name="value" rows="{{ min(5, max(1, (int) ceil(mb_strlen($item['key']) / 70))) }}" class="block min-h-[2.625rem] w-full rounded-md border border-line-strong bg-surface px-3 py-2 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20" aria-label="{{ $item['key'] }}" placeholder="{{ __('Varsayılanı kullan') }}">{{ session('failed_key') === $item['key'] ? old('value') : ($overrides[$item['key']] ?? '') }}</textarea>
                            <x-ui.button type="submit" size="sm" variant="secondary" class="!h-[2.625rem]">{{ __('Kaydet') }}</x-ui.button>
                        </form>
                        @if (session('failed_key') === $item['key'])@error('value')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror @endif
                        @if ($changed)
                            <form method="POST" action="{{ route('admin.texts.update') }}" class="mt-1.5">@csrf<input type="hidden" name="key" value="{{ $item['key'] }}"><input type="hidden" name="value" value=""><button type="submit" class="text-xs text-muted underline hover:text-ink">{{ __('Varsayılana dön') }}</button></form>
                        @endif
                    </div>
                </li>
            @empty
                <li class="p-6"><x-ui.empty :title="__('Metin bulunamadı')" /></li>
            @endforelse
        </ul>
    </div>

    @if ($page > 1 || $page * $perPage < $total)
        <div class="mt-4 flex justify-end gap-2">
            @if ($page > 1)<x-ui.button size="sm" variant="secondary" :href="request()->fullUrlWithQuery(['sayfa' => $page - 1])">← {{ __('Önceki') }}</x-ui.button>@endif
            @if ($page * $perPage < $total)<x-ui.button size="sm" variant="secondary" :href="request()->fullUrlWithQuery(['sayfa' => $page + 1])">{{ __('Sonraki') }} →</x-ui.button>@endif
        </div>
    @endif
</x-layouts.admin>
