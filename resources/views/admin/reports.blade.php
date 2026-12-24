@php($G = \App\Services\Sales\SalesGroups::class)
@php($trend = fn ($cur, $prev) => \App\Services\Sales\SalesStats::trend((int) $cur, (int) $prev))
@php($points = $series['points'])
@php($n = max(1, count($points)))
<x-layouts.admin :title="__('Raporlar')" :subtitle="__(':a – :b', ['a' => $from->format('d.m.Y'), 'b' => $to->format('d.m.Y')])">
    <x-slot:actions>
        <x-ui.button :href="route('admin.reports.export', request()->query())" variant="secondary" size="sm">{{ __('Excel') }}</x-ui.button>
        <x-ui.button :href="route('admin.reports.export', request()->query() + ['format' => 'csv'])" variant="secondary" size="sm">{{ __('CSV') }}</x-ui.button>
    </x-slot:actions>

    {{-- Dönem --}}
    <div class="flex flex-wrap gap-1.5" role="group" aria-label="{{ __('Dönem') }}">
        @foreach ($periods as $key => $label)
            <a href="{{ route('admin.reports', ['donem' => $key]) }}" @if ($period === $key) aria-current="true" @endif
               @class(['inline-flex h-8 items-center rounded-md border px-3 text-sm', 'border-brand bg-brand-50 font-medium text-brand' => $period === $key, 'border-line bg-surface text-muted hover:border-line-strong hover:text-ink' => $period !== $key])>{{ $label }}</a>
        @endforeach
    </div>
    <form method="GET" class="mt-3 flex flex-wrap items-end gap-2">
        <div class="w-40"><x-ui.input name="baslangic" type="date" :label="__('Başlangıç')" :value="$from->toDateString()" /></div>
        <div class="w-40"><x-ui.input name="bitis" type="date" :label="__('Bitiş')" :value="$to->toDateString()" /></div>
        <x-ui.button type="submit" variant="secondary">{{ __('Göster') }}</x-ui.button>
        <x-ui.button :href="route('admin.orders.index', ['baslangic' => $from->toDateString(), 'bitis' => $to->toDateString(), 'durum' => 'paid'])" variant="ghost">{{ __('Siparişleri gör') }}</x-ui.button>
    </form>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat icon="wallet" :label="__('Ciro')" :value="money($summary['revenue'])" :note="($t = $trend($summary['revenue'], $previous['revenue'])) ? __(':t önceki döneme göre', ['t' => $t]) : null" />
        <x-admin.stat icon="receipt" :label="__('Ödenen sipariş')" :value="$summary['count']" :note="__('Ortalama :a', ['a' => money($summary['average'])])" />
        <x-admin.stat icon="tag" :label="__('Verilen indirim')" :value="money($summary['discounts'])" tone="accent" />
        <x-admin.stat icon="users" :label="__('Yeni öğrenci')" :value="$summary['students']" :note="($t = $trend($summary['students'], $previous['students'])) ? __(':t önceki döneme göre', ['t' => $t]) : null" tone="success" />
    </div>
    @if ($summary['refunds'] || $summary['shipping'])
        <p class="mt-3 text-sm text-muted">@if ($summary['refunds']){{ __('İade: :a (:n sipariş).', ['a' => money($summary['refunds']), 'n' => $summary['refund_count']]) }}@endif @if ($summary['shipping']){{ __('Kargo geliri: :a.', ['a' => money($summary['shipping'])]) }}@endif</p>
    @endif

    {{-- Zaman serisi (saf SVG) --}}
    <x-admin.section :title="$series['unit'] === 'day' ? __('Günlük ciro') : __('Aylık ciro')" icon="chart" class="mt-8">
        @if ($summary['count'] === 0)
            <p class="text-sm text-muted">{{ __('Bu aralıkta ödeme yok.') }}</p>
        @else
            <svg viewBox="0 0 {{ $n * 10 }} 100" preserveAspectRatio="none" class="h-48 w-full" role="img" aria-label="{{ __('Ciro grafiği') }}">
                <line x1="0" y1="99.5" x2="{{ $n * 10 }}" y2="99.5" class="text-muted" stroke="currentColor" stroke-opacity="0.3" stroke-width="1" vector-effect="non-scaling-stroke" />
                @foreach ($points as $i => $p)
                    @php($h = $p['total'] > 0 ? max(1.5, $p['total'] / $series['max'] * 96) : 0)
                    <rect x="{{ $i * 10 + 1.5 }}" y="{{ 99 - $h }}" width="7" height="{{ $h }}" rx="0.6" fill="currentColor" class="text-brand"><title>{{ $p['label'] }}: {{ money($p['total']) }} · {{ __(':n sipariş', ['n' => $p['count']]) }}</title></rect>
                @endforeach
            </svg>
            <div class="mt-1 flex justify-between text-xs tabular-nums text-muted"><span>{{ $points[0]['label'] }}</span>@if ($n > 2)<span>{{ $points[intdiv($n, 2)]['label'] }}</span>@endif<span>{{ $points[$n - 1]['label'] }}</span></div>
            <p class="mt-2 text-xs text-muted">{{ __('En yüksek: :a', ['a' => money($series['max'])]) }}</p>
            <details class="mt-4">
                <summary class="cursor-pointer text-sm text-brand">{{ __('Tablo olarak göster') }}</summary>
                <div class="mt-2 max-h-80 overflow-auto"><table class="w-full text-left text-sm"><tbody>
                    @foreach (array_reverse(array_filter($points, fn ($p) => $p['count'] > 0)) as $p)
                        <tr class="border-b border-line last:border-0"><td class="py-1.5 pr-3">{{ $p['label'] }}</td><td class="py-1.5 pr-3 text-muted">{{ __(':n sipariş', ['n' => $p['count']]) }}</td><td class="py-1.5 text-right tabular-nums">{{ money($p['total']) }}</td></tr>
                    @endforeach
                </tbody></table></div>
            </details>
        @endif
    </x-admin.section>

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <x-admin.section :title="__('Ürün türüne göre')" icon="layers">
            @forelse ($groups as $g)
                <div class="py-1.5 text-sm">
                    <div class="flex justify-between gap-3"><span>{{ $g['label'] }} <span class="text-muted">({{ $g['quantity'] }})</span></span><span class="tabular-nums">{{ money($g['amount']) }} <span class="text-muted">· %{{ $g['pct'] }}</span></span></div>
                    <div class="mt-1 h-2 overflow-hidden rounded-sm bg-line" aria-hidden="true"><div class="h-full {{ $G::bg($g['type']) }}" style="width: {{ $g['pct'] }}%"></div></div>
                </div>
            @empty
                <p class="text-sm text-muted">{{ __('Veri yok.') }}</p>
            @endforelse
        </x-admin.section>

        <x-admin.section :title="__('En çok satanlar')" icon="star">
            @forelse ($top as $r)
                <div class="py-1.5 text-sm">
                    <div class="flex justify-between gap-3"><span class="min-w-0 break-words">{{ $r['title'] }} <span class="text-muted">× {{ $r['quantity'] }}</span></span><span class="shrink-0 tabular-nums">{{ money($r['amount']) }}</span></div>
                    <div class="mt-1 h-2 overflow-hidden rounded-sm bg-line" aria-hidden="true"><div class="h-full {{ $G::bg($r['type']) }}" style="width: {{ $r['pct'] }}%"></div></div>
                </div>
            @empty
                <p class="text-sm text-muted">{{ __('Veri yok.') }}</p>
            @endforelse
        </x-admin.section>

        <x-admin.section :title="__('Ödeme yöntemine göre')" icon="card">
            @forelse ($methods as $m)
                <div class="flex justify-between gap-3 border-b border-line py-2 text-sm last:border-0"><span>{{ $m['label'] }} <span class="text-muted">({{ $m['count'] }})</span></span><span class="tabular-nums">{{ money($m['amount']) }} <span class="text-muted">· %{{ $m['pct'] }}</span></span></div>
            @empty
                <p class="text-sm text-muted">{{ __('Veri yok.') }}</p>
            @endforelse
        </x-admin.section>

        <x-admin.section :title="__('Satış hunisi')" icon="arrow-up">
            @foreach ($funnel['steps'] as $s)
                <div class="py-1.5 text-sm">
                    <div class="flex justify-between"><span>{{ $s['label'] }}</span><span class="tabular-nums">{{ $s['value'] }}</span></div>
                    <div class="mt-1 h-2 overflow-hidden rounded-sm bg-line" aria-hidden="true"><div class="h-full bg-brand" style="width: {{ $s['pct'] }}%"></div></div>
                </div>
            @endforeach
            <p class="mt-2 text-sm text-muted">{{ __('Dönüşüm: %:p (sepetten ödemeye)', ['p' => $funnel['conversion']]) }}</p>
        </x-admin.section>

        <x-admin.section :title="__('Kupon performansı')" icon="percent">
            @if ($coupons)
                <div class="overflow-x-auto"><table class="w-full text-left text-sm">
                    <thead class="text-muted"><tr><th class="py-1.5 pr-3">{{ __('Kod') }}</th><th class="py-1.5 pr-3 text-right">{{ __('Kullanım') }}</th><th class="py-1.5 pr-3 text-right">{{ __('İndirim') }}</th><th class="py-1.5 text-right">{{ __('Ciro') }}</th></tr></thead>
                    <tbody>@foreach ($coupons as $c)<tr class="border-t border-line"><td class="py-1.5 pr-3 font-mono">{{ $c['code'] }}</td><td class="py-1.5 pr-3 text-right tabular-nums">{{ $c['uses'] }}</td><td class="py-1.5 pr-3 text-right tabular-nums">−{{ money($c['discount']) }}</td><td class="py-1.5 text-right tabular-nums">{{ money($c['revenue']) }}</td></tr>@endforeach</tbody>
                </table></div>
            @else
                <p class="text-sm text-muted">{{ __('Bu aralıkta kupon kullanılmadı.') }}</p>
            @endif
        </x-admin.section>

        <x-admin.section :title="__('Eğitim tamamlama')" icon="award">
            @forelse ($completion as $c)
                <div class="py-1.5 text-sm">
                    <div class="flex justify-between gap-3"><span class="min-w-0 break-words">{{ $c['title'] }}</span><span class="shrink-0 tabular-nums">{{ $c['done'] }} / {{ $c['total'] }} · %{{ $c['rate'] }}</span></div>
                    <div class="mt-1"><x-ui.progress :value="$c['rate']" /></div>
                </div>
            @empty
                <p class="text-sm text-muted">{{ __('Kayıt yok.') }}</p>
            @endforelse
        </x-admin.section>
    </div>
</x-layouts.admin>
