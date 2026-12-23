<x-layouts.admin :title="__('Denemeler · :t', ['t' => $quiz->title])" :subtitle="$quiz->course?->title">
    <x-slot:actions>
        @can('update', $quiz)<x-ui.button :href="route('admin.quizzes.edit', $quiz)" variant="secondary" size="sm">{{ __('Sınavı düzenle') }}</x-ui.button>@endcan
    </x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-5">
        @foreach ([
            [__('Deneme'), $summary['finished']],
            [__('Öğrenci'), $summary['students']],
            [__('Ort. puan'), $summary['avg'] !== null ? '%'.round($summary['avg']) : '—'],
            [__('Geçen'), $summary['passed']],
            [__('Bekleyen'), $summary['pending']],
        ] as [$label, $value])
            <div class="rounded-lg border border-line bg-surface p-4 shadow-card"><dt class="text-xs text-muted">{{ $label }}</dt><dd class="mt-1 text-xl font-semibold tabular-nums">{{ $value }}</dd></div>
        @endforeach
    </dl>

    <div class="mt-6 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="flex flex-1 flex-wrap items-end gap-2" role="search">
            <div class="min-w-56 flex-1 sm:max-w-xs"><x-ui.input name="q" :value="$search" :placeholder="__('Öğrenci ara')" :aria-label="__('Öğrenci ara')" class="!h-10" /></div>
            <div class="w-52"><x-ui.select name="durum" :options="collect(\App\Enums\QuizAttemptStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])" :value="$status?->value" :placeholder="__('Tüm durumlar')" :aria-label="__('Durum')" class="!h-10" /></div>
            <x-ui.button type="submit" variant="secondary" size="sm">{{ __('Süz') }}</x-ui.button>
        </form>
        @can('update', $quiz)
            @if ($summary['finished'])
                <form method="POST" action="{{ route('admin.quizzes.attempts.regrade-all', $quiz) }}" onsubmit="return confirm(@js(__('Tüm denemeler güncel cevap anahtarıyla yeniden puanlansın mı?')))">@csrf<x-ui.button type="submit" variant="ghost" size="sm">{{ __('Tümünü yeniden puanla') }}</x-ui.button></form>
            @endif
        @endcan
    </div>

    <div class="mt-3 overflow-x-auto rounded-lg border border-line bg-surface shadow-card">
        <table class="w-full min-w-[44rem] text-sm">
            <thead class="border-b border-line text-left text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Öğrenci') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Tarih') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Süre') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Puan') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Durum') }}</th>
                    <th class="px-4 py-3"><span class="sr-only">{{ __('İşlemler') }}</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($attempts as $a)
                    @php($sec = $a->durationSeconds())
                    <tr class="hover:bg-paper/60">
                        <td class="px-4 py-3"><span class="font-medium">{{ $a->user?->name }}</span><span class="block text-xs text-muted">{{ $a->user?->email }}</span></td>
                        <td class="px-4 py-3 text-muted">{{ tr_date($a->completed_at ?? $a->started_at ?? $a->created_at) }} {{ ($a->completed_at ?? $a->started_at ?? $a->created_at)?->format('H:i') }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-muted">{{ $sec === null ? '—' : ($sec >= 3600 ? gmdate('G:i:s', $sec) : gmdate('i:s', $sec)) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">@if (! $a->isOpen())<span class="font-medium">%{{ $a->score }}</span> <span class="text-xs text-muted">{{ $a->points_earned }}/{{ $a->points_total }}</span>@else — @endif</td>
                        <td class="px-4 py-3">
                            @if ($a->isOpen() || $a->isPending())<x-ui.badge :tone="$a->status->tone()">{{ $a->status->label() }}</x-ui.badge>
                            @else<x-ui.badge :tone="$a->passed ? 'success' : 'danger'">{{ $a->passed ? __('Geçti') : __('Kaldı') }}</x-ui.badge>@endif
                        </td>
                        <td class="px-4 py-3 text-right">@unless ($a->isOpen())<a href="{{ route('admin.quizzes.attempts.show', $a) }}" class="text-brand hover:underline">{{ $a->isPending() ? __('Puanla') : __('İncele') }}</a>@endunless</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-muted">{{ __('Henüz deneme yok.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $attempts->links() }}</div>

    @if ($questions->isNotEmpty())
        <x-admin.section :title="__('Soru istatistikleri')" icon="chart" class="mt-8">
            <ol class="divide-y divide-line">
                @foreach ($questions as $q)
                    @php($s = $stats[$q->id] ?? null)
                    <li class="grid gap-2 py-3 sm:grid-cols-[1fr_14rem] sm:items-center">
                        <p class="text-sm"><span class="text-muted">{{ $loop->iteration }}.</span> {{ $q->body }} <span class="text-xs text-muted">· {{ $q->type->label() }}</span></p>
                        <div class="flex items-center gap-3">
                            <div class="flex-1"><x-ui.progress :value="$s['rate'] ?? 0" /></div>
                            <span class="w-24 text-right text-xs tabular-nums text-muted">{{ $s ? __('%:r · :c/:n', ['r' => $s['rate'], 'c' => $s['correct'], 'n' => $s['answered']]) : '—' }}</span>
                        </div>
                    </li>
                @endforeach
            </ol>
        </x-admin.section>
    @endif
</x-layouts.admin>
