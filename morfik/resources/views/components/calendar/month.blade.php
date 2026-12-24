{{-- Ay takvimi: md ve üstünde 7 sütunlu ızgara, mobilde gün gün liste. items: tarih (Y-m-d) => öğe listesi (CalendarFeed). --}}
@props(['month', 'items', 'baseUrl', 'minMonth' => null, 'emptyText' => null, 'query' => []])
@php
    [$gridStart, $gridEnd] = \App\Services\Calendar\CalendarFeed::grid($month);
    $prev = $month->copy()->subMonth();
    $next = $month->copy()->addMonth();
    $canPrev = ! $minMonth || $prev->gte($minMonth->copy()->startOfMonth());
    $link = fn ($m) => $baseUrl.'?'.http_build_query(array_filter($query + ['ay' => $m->format('Y-m')]));
    $tones = [
        'brand' => 'bg-brand-50 text-brand hover:bg-brand-100',
        'accent' => 'bg-accent-50 text-accent-700 hover:bg-accent-50/70',
        'success' => 'bg-success-50 text-success',
        'warning' => 'bg-warning-50 text-warning',
        'danger' => 'bg-danger-50 text-danger',
        'neutral' => 'bg-line/60 text-ink',
    ];
    $dots = ['brand' => 'bg-brand', 'accent' => 'bg-accent', 'success' => 'bg-success', 'warning' => 'bg-warning', 'danger' => 'bg-danger', 'neutral' => 'bg-muted'];
    $monthItems = collect($items)->filter(fn ($list, $date) => \Illuminate\Support\Carbon::parse($date)->isSameMonth($month))->sortKeys();
    $weekdays = [__('Pzt'), __('Sal'), __('Çar'), __('Per'), __('Cum'), __('Cmt'), __('Paz')];
@endphp
<div {{ $attributes->merge(['class' => 'min-w-0']) }}>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl capitalize">{{ $month->copy()->locale('tr')->translatedFormat('F Y') }}</h2>
        <nav class="flex items-center gap-2" aria-label="{{ __('Ay seçimi') }}">
            @if ($canPrev)<x-ui.button :href="$link($prev)" variant="secondary" size="sm" rel="prev">← <span class="sr-only sm:not-sr-only">{{ $prev->copy()->locale('tr')->translatedFormat('F') }}</span></x-ui.button>@endif
            @unless ($month->isSameMonth(now()))<x-ui.button :href="$link(now())" variant="ghost" size="sm">{{ __('Bu ay') }}</x-ui.button>@endunless
            <x-ui.button :href="$link($next)" variant="secondary" size="sm" rel="next"><span class="sr-only sm:not-sr-only">{{ $next->copy()->locale('tr')->translatedFormat('F') }}</span> →</x-ui.button>
        </nav>
    </div>

    {{-- Masaüstü: ızgara --}}
    <div class="mt-4 hidden overflow-hidden rounded-lg border border-line bg-surface shadow-card md:block">
        <div class="grid grid-cols-7 border-b border-line bg-paper text-center text-xs font-medium uppercase tracking-wide text-muted">
            @foreach ($weekdays as $w)<div class="px-2 py-2">{{ $w }}</div>@endforeach
        </div>
        <div class="grid grid-cols-7">
            @for ($d = $gridStart->copy(); $d->lte($gridEnd); $d->addDay())
                @php($key = $d->toDateString())
                @php($dayItems = collect($items[$key] ?? []))
                <div @class(['min-h-28 min-w-0 border-b border-r border-line p-1.5 [&:nth-child(7n)]:border-r-0', 'bg-paper/60' => ! $d->isSameMonth($month)])>
                    <p @class(['mb-1 text-right text-xs tabular-nums', 'text-muted/70' => ! $d->isSameMonth($month), 'text-muted' => $d->isSameMonth($month) && ! $d->isToday()])>
                        @if ($d->isToday())<span class="inline-grid size-6 place-items-center rounded-full bg-brand font-semibold text-white">{{ $d->day }}</span>@else{{ $d->day }}@endif
                    </p>
                    <ul class="space-y-1">
                        @foreach ($dayItems->take(4) as $item)
                            <li>
                                <a @if ($item['url']) href="{{ $item['url'] }}" @endif title="{{ $item['title'] }}{{ $item['meta'] ? ' · '.$item['meta'] : '' }}" class="block truncate rounded-sm px-1.5 py-0.5 text-xs {{ $tones[$item['tone']] ?? $tones['neutral'] }}">
                                    @if ($item['time'])<span class="tabular-nums opacity-80">{{ \Illuminate\Support\Str::before($item['time'], '–') }}</span> @endif{{ $item['title'] }}
                                </a>
                            </li>
                        @endforeach
                        @if ($dayItems->count() > 4)<li class="px-1.5 text-xs text-muted">{{ __('+:n daha', ['n' => $dayItems->count() - 4]) }}</li>@endif
                    </ul>
                </div>
            @endfor
        </div>
    </div>

    {{-- Mobil: liste --}}
    <div class="mt-4 space-y-3 md:hidden">
        @forelse ($monthItems as $date => $list)
            @php($d = \Illuminate\Support\Carbon::parse($date)->locale('tr'))
            <section class="rounded-lg border border-line bg-surface p-3 shadow-card">
                <h3 class="flex items-center gap-2 text-sm font-semibold">
                    <span @class(['grid size-9 shrink-0 place-items-center rounded-md text-base tabular-nums', 'bg-brand text-white' => $d->isToday(), 'bg-brand-50 text-brand' => ! $d->isToday()])>{{ $d->day }}</span>
                    <span class="capitalize">{{ $d->translatedFormat('l') }}@if ($d->isToday()) · {{ __('Bugün') }}@endif</span>
                </h3>
                <ul class="mt-2 divide-y divide-line">
                    @foreach ($list as $item)
                        <li>
                            <a @if ($item['url']) href="{{ $item['url'] }}" @endif class="flex min-h-11 items-start gap-3 py-2">
                                <span class="mt-1.5 size-2.5 shrink-0 rounded-full {{ $dots[$item['tone']] ?? $dots['neutral'] }}" aria-hidden="true"></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block break-words text-sm font-medium">{{ $item['title'] }}</span>
                                    <span class="block text-xs text-muted">{{ $item['time'] }}@if ($item['meta']) · {{ $item['meta'] }}@endif</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <x-ui.empty :title="__('Bu ay kayıt yok')" :text="$emptyText ?? ''" />
        @endforelse
    </div>
</div>
