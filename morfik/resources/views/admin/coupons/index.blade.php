@php($labels = \App\Services\Sales\CouponState::labels())
<x-layouts.admin :title="__('Kuponlar')" :subtitle="__('İndirim kodları, kullanım limitleri ve performans')">
    <x-slot:actions>
        <x-ui.button :href="route('admin.coupons.export', ['format' => 'xlsx'])" variant="secondary" size="sm">{{ __('Excel') }}</x-ui.button>
        <x-ui.button :href="route('admin.coupons.create')" size="sm">{{ __('Yeni kupon') }}</x-ui.button>
    </x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat icon="percent" :label="__('Aktif kupon')" :value="$stats['active']" />
        <x-admin.stat icon="receipt" :label="__('Kuponlu ödenen sipariş')" :value="$stats['uses']" />
        <x-admin.stat icon="tag" :label="__('Verilen indirim')" :value="money($stats['discount'])" tone="accent" />
        <x-admin.stat icon="wallet" :label="__('Kuponlu ciro')" :value="money($stats['revenue'])" tone="success" />
    </div>

    <nav class="-mx-1 mt-8 flex gap-1 overflow-x-auto border-b border-line px-1" aria-label="{{ __('Durum') }}">
        @foreach (['' => __('Tümü')] + $labels as $key => $label)
            <a href="{{ request()->fullUrlWithQuery(['durum' => $key ?: null]) }}" @if ($tab === $key) aria-current="page" @endif
               @class(['inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 px-3 py-2.5 text-sm', 'border-brand font-medium text-brand' => $tab === $key, 'border-transparent text-muted hover:text-ink' => $tab !== $key])>
                {{ $label }}<span class="rounded-sm bg-paper px-1.5 text-xs tabular-nums text-muted">{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    <form method="GET" class="mt-4 flex flex-wrap items-center gap-2">
        @if ($tab !== '')<input type="hidden" name="durum" value="{{ $tab }}">@endif
        <div class="w-56"><x-ui.input name="q" :value="$q" :placeholder="__('Kod veya notta ara…')" aria-label="{{ __('Ara') }}" /></div>
        <x-ui.button type="submit" variant="secondary">{{ __('Ara') }}</x-ui.button>
    </form>

    <div class="mt-5">
        @if ($coupons->isEmpty())
            <x-ui.empty :title="__('Kupon yok.')"><x-ui.button :href="route('admin.coupons.create')" size="sm">{{ __('Yeni kupon') }}</x-ui.button></x-ui.empty>
        @else
            <ul class="space-y-3 md:hidden">
                @foreach ($coupons as $c)
                    <li class="rounded-lg border border-line bg-surface p-3">
                        <div class="flex items-start justify-between gap-3">
                            <a href="{{ route('admin.coupons.show', $c) }}" class="break-all font-mono font-medium text-brand hover:underline">{{ $c->code }}</a>
                            <x-ui.badge :tone="\App\Services\Sales\CouponState::tone($states[$c->id])">{{ $labels[$states[$c->id]] }}</x-ui.badge>
                        </div>
                        <p class="mt-1 text-sm">{{ $c->type->value === 'percent' ? '%'.$c->value : money($c->value) }} · <span class="text-muted">{{ $scopeNames[$c->id] ?? '' }}</span></p>
                        <p class="mt-1 text-xs text-muted">{{ __(':u kullanım', ['u' => $c->used_count]) }}@if ($c->max_uses) / {{ $c->max_uses }}@endif @if ($c->expires_at) · {{ __('Bitiş :d', ['d' => $c->expires_at->format('d.m.Y')]) }}@endif</p>
                        @include('admin.coupons._toggle', ['class' => 'mt-2'])
                    </li>
                @endforeach
            </ul>

            <div class="hidden overflow-x-auto rounded-lg border border-line bg-surface md:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-paper text-muted">
                        <tr><th class="px-4 py-3">{{ __('Kod') }}</th><th class="px-4 py-3">{{ __('İndirim') }}</th><th class="px-4 py-3">{{ __('Kapsam') }}</th><th class="px-4 py-3">{{ __('Kullanım') }}</th><th class="px-4 py-3">{{ __('Geçerlilik') }}</th><th class="px-4 py-3 text-right">{{ __('Ciro') }}</th><th class="px-4 py-3">{{ __('Durum') }}</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($coupons as $c)
                            @php($r = $revenue[$c->id] ?? null)
                            <tr class="border-b border-line align-top last:border-0 hover:bg-brand-50/40">
                                <td class="px-4 py-3"><a href="{{ route('admin.coupons.show', $c) }}" class="font-mono font-medium text-brand hover:underline">{{ $c->code }}</a>@if ($c->note)<p class="max-w-48 truncate text-xs text-muted">{{ $c->note }}</p>@endif</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $c->type->value === 'percent' ? '%'.$c->value : money($c->value) }}@if ($c->min_amount)<p class="text-xs text-muted">{{ __('En az :m', ['m' => money($c->min_amount)]) }}</p>@endif</td>
                                <td class="max-w-56 px-4 py-3">{{ $scopeNames[$c->id] ?? '' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="tabular-nums">{{ $c->used_count }}{{ $c->max_uses ? ' / '.$c->max_uses : '' }}</span>
                                    @if ($c->max_uses)<span class="mt-1 block h-2 w-24 overflow-hidden rounded-full bg-line" aria-hidden="true"><span class="block h-full rounded-full bg-brand" style="width: {{ min(100, round($c->used_count / $c->max_uses * 100)) }}%"></span></span>@endif
                                    @if ($c->max_uses_per_user)<p class="text-xs text-muted">{{ __('kişi başı :n', ['n' => $c->max_uses_per_user]) }}</p>@endif
                                </td>
                                <td class="px-4 py-3 text-xs text-muted whitespace-nowrap">{{ $c->starts_at?->format('d.m.Y') ?? '—' }} → {{ $c->expires_at?->format('d.m.Y') ?? __('süresiz') }}</td>
                                <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ $r ? money((int) $r->t) : '—' }}@if ($r)<p class="text-xs text-muted">−{{ money((int) $r->d) }}</p>@endif</td>
                                <td class="px-4 py-3"><x-ui.badge :tone="\App\Services\Sales\CouponState::tone($states[$c->id])">{{ $labels[$states[$c->id]] }}</x-ui.badge>@include('admin.coupons._toggle', ['class' => 'mt-1.5'])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.admin>
