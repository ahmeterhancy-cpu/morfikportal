@php($tabs = ['' => __('Tümü'), 'pending' => __('Bekliyor'), 'paid' => __('Ödendi'), 'failed' => __('Başarısız'), 'cancelled' => __('İptal'), 'refunded' => __('İade')])
@php($status = $f['durum'] ?? '')
@php($period = $f['donem'] ?? '')
@php($custom = filled($f['baslangic'] ?? null) || filled($f['bitis'] ?? null))
<x-layouts.admin :title="__('Siparişler')" :subtitle="__('Siparişler, ödemeler, havale onayı ve iadeler')">
    <x-slot:actions>
        <x-ui.button :href="route('admin.orders.export', $f + ['format' => 'xlsx'])" variant="secondary" size="sm">{{ __('Excel') }}</x-ui.button>
        <x-ui.button :href="route('admin.orders.export', $f)" variant="secondary" size="sm">{{ __('CSV') }}</x-ui.button>
    </x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if (session('error'))<x-ui.alert tone="danger" class="mb-4">{{ session('error') }}</x-ui.alert>@endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat icon="wallet" :label="__('Ciro (süzgece göre)')" :value="money($kpis['revenue'])" :note="__(':n ödenen sipariş', ['n' => $kpis['paid']])" />
        <x-admin.stat icon="receipt" :label="__('Onay bekleyen havale')" :value="$kpis['awaiting']" :href="route('admin.orders.index', ['durum' => 'pending', 'yontem' => 'bank_transfer'])" :tone="$kpis['awaiting'] ? 'warning' : 'brand'" />
        <x-admin.stat icon="truck" :label="__('Kargo bekleyen')" :value="$kpis['shipping']" :href="route('admin.orders.index', ['kargo' => 'bekliyor'])" :tone="$kpis['shipping'] ? 'accent' : 'brand'" />
        <x-admin.stat icon="repeat" :label="__('İade edilen')" :value="money($kpis['refunds'])" :note="__(':n sipariş', ['n' => $counts['refunded'] ?? 0])" />
    </div>

    {{-- Durum sekmeleri --}}
    <nav class="-mx-1 mt-8 flex gap-1 overflow-x-auto border-b border-line px-1" aria-label="{{ __('Durum') }}">
        @foreach ($tabs as $key => $label)
            <a href="{{ request()->fullUrlWithQuery(['durum' => $key ?: null, 'page' => null]) }}" @if ($status === $key) aria-current="page" @endif
               @class(['inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 px-3 py-2.5 text-sm', 'border-brand font-medium text-brand' => $status === $key, 'border-transparent text-muted hover:text-ink' => $status !== $key])>
                {{ $label }}<span class="rounded-sm bg-paper px-1.5 text-xs tabular-nums text-muted">{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Dönem --}}
    <div class="mt-4 flex flex-wrap gap-1.5" role="group" aria-label="{{ __('Dönem') }}">
        @foreach ($periods as $key => $label)
            @php($on = ! $custom && $period === $key)
            <a href="{{ request()->fullUrlWithQuery(['donem' => $key ?: null, 'baslangic' => null, 'bitis' => null, 'page' => null]) }}" @if ($on) aria-current="true" @endif
               @class(['inline-flex h-8 items-center rounded-md border px-3 text-sm', 'border-brand bg-brand-50 font-medium text-brand' => $on, 'border-line bg-surface text-muted hover:border-line-strong hover:text-ink' => ! $on])>{{ $label }}</a>
        @endforeach
    </div>

    {{-- Süzgeçler --}}
    <form method="GET" class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-6">
        @if ($status !== '')<input type="hidden" name="durum" value="{{ $status }}">@endif
        @if (! empty($f['kargo']))<input type="hidden" name="kargo" value="{{ $f['kargo'] }}">@endif
        <div class="sm:col-span-2"><x-ui.input name="q" :value="$f['q'] ?? ''" :placeholder="__('Sipariş no, ad, e-posta, kupon')" aria-label="{{ __('Ara') }}" /></div>
        <x-ui.select name="yontem" aria-label="{{ __('Ödeme yöntemi') }}" :value="$f['yontem'] ?? ''" :options="\App\Enums\PaymentMethod::options()" :placeholder="__('Tüm yöntemler')" />
        <x-ui.select name="tur" aria-label="{{ __('Ürün türü') }}" :value="$f['tur'] ?? ''" :options="$types" :placeholder="__('Tüm ürün türleri')" />
        <x-ui.input name="baslangic" type="date" :value="$f['baslangic'] ?? ''" aria-label="{{ __('Başlangıç') }}" />
        <x-ui.input name="bitis" type="date" :value="$f['bitis'] ?? ''" aria-label="{{ __('Bitiş') }}" />
        <div class="flex flex-wrap items-center gap-3 sm:col-span-2 lg:col-span-6">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="kupon" value="1" class="size-4 rounded border-line-strong text-brand" @checked(($f['kupon'] ?? '') === '1')> {{ __('Yalnız kuponlu') }}</label>
            <x-ui.button type="submit" variant="secondary" size="sm">{{ __('Uygula') }}</x-ui.button>
            @if ($f)<a href="{{ route('admin.orders.index') }}" class="text-sm text-muted hover:text-ink">{{ __('Süzgeçleri temizle') }}</a>@endif
            @if (! empty($f['kargo']))<x-ui.badge tone="accent">{{ __('Kargo bekleyenler') }}</x-ui.badge>@endif
        </div>
    </form>

    <div class="mt-5">
        @if ($orders->isEmpty())
            <x-ui.empty :title="__('Sipariş yok.')" />
        @else
            {{-- Mobil: kartlar --}}
            <ul class="space-y-3 md:hidden">
                @foreach ($orders as $o)
                    <li class="rounded-lg border border-line bg-surface p-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('admin.orders.show', $o) }}" class="font-medium text-brand hover:underline">{{ $o->number }}</a>
                                <p class="text-xs text-muted">{{ $o->created_at->format('d.m.Y H:i') }} · {{ $o->user->name }}</p>
                            </div>
                            <x-ui.badge :tone="$o->statusTone()">{{ $o->status->label() }}</x-ui.badge>
                        </div>
                        <p class="mt-2 break-words text-sm">{{ $o->items->first()?->title }}@if ($o->items->count() > 1) <span class="text-muted">+{{ $o->items->count() - 1 }}</span>@endif</p>
                        <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-sm">
                            <span class="font-semibold tabular-nums">{{ money($o->total) }}</span>
                            <span class="text-muted">{{ $o->payment_method?->label() ?? __('Ücretsiz') }}</span>
                        </div>
                        @include('admin.orders._row-approve')
                    </li>
                @endforeach
            </ul>

            {{-- Masaüstü: tablo --}}
            <div class="hidden overflow-x-auto rounded-lg border border-line bg-surface md:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-paper text-muted">
                        <tr>
                            <th class="px-4 py-3">{{ __('Sipariş') }}</th>
                            <th class="px-4 py-3">{{ __('Müşteri') }}</th>
                            <th class="px-4 py-3">{{ __('Ürünler') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Tutar') }}</th>
                            <th class="px-4 py-3">{{ __('Yöntem') }}</th>
                            <th class="px-4 py-3">{{ __('Durum') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $o)
                            <tr class="border-b border-line align-top last:border-0 hover:bg-brand-50/40">
                                <td class="px-4 py-3 whitespace-nowrap"><a href="{{ route('admin.orders.show', $o) }}" class="font-medium text-brand hover:underline">{{ $o->number }}</a><p class="text-xs text-muted">{{ $o->created_at->format('d.m.Y H:i') }}</p></td>
                                <td class="px-4 py-3"><p>{{ $o->user->name }}</p><p class="text-xs text-muted">{{ $o->user->email }}</p></td>
                                <td class="max-w-64 px-4 py-3"><p class="truncate">{{ $o->items->first()?->title }}</p>@if ($o->items->count() > 1)<p class="text-xs text-muted">{{ __('+:n kalem daha', ['n' => $o->items->count() - 1]) }}</p>@endif</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap"><span class="font-medium tabular-nums">{{ money($o->total) }}</span>@if ($o->coupon_code)<p class="font-mono text-xs text-muted">{{ $o->coupon_code }}</p>@endif</td>
                                <td class="px-4 py-3">{{ $o->payment_method?->label() ?? __('Ücretsiz') }}</td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :tone="$o->statusTone()">{{ $o->status->label() }}</x-ui.badge>
                                    @if ($o->status === \App\Enums\OrderStatus::Paid && $o->shipping_status === 'pending')<p class="mt-1"><x-ui.badge tone="accent">{{ __('Kargo bekliyor') }}</x-ui.badge></p>@endif
                                    @include('admin.orders._row-approve')
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-6">{{ $orders->links() }}</div>
</x-layouts.admin>
