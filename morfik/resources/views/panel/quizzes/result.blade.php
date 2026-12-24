<x-layouts.panel :title="$quiz->title">
    <a href="{{ route('panel.quizzes.show', $quiz) }}" class="text-sm text-muted hover:text-ink">← {{ $quiz->title }}</a>

    <x-ui.card class="mt-3">
        <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
            @if ($attempt->isPending())
                <div>
                    <p class="text-xl font-semibold">{{ __('Değerlendirme bekleniyor') }}</p>
                    <p class="mt-1 text-sm text-muted">{{ __('Açık uçlu cevaplarınız eğitmen tarafından puanlanınca sonuç burada görünür.') }}</p>
                </div>
            @else
                <p @class(['text-4xl font-semibold tabular-nums', 'text-success' => $attempt->passed, 'text-danger' => ! $attempt->passed])>%{{ $attempt->score }}</p>
                <div>
                    <p class="text-lg font-medium">{{ $attempt->passed ? __('Tebrikler, sınavı geçtiniz.') : __('Bu denemede geçme notuna ulaşılamadı.') }}</p>
                    <p class="text-sm text-muted">{{ __(':e / :t puan · geçme notu %:p', ['e' => $attempt->points_earned, 't' => $attempt->points_total, 'p' => $quiz->pass_score]) }}</p>
                </div>
            @endif
            <div class="flex flex-wrap gap-2 sm:ml-auto">
                @if (! $attempt->passed && $canRetry)
                    <form method="POST" action="{{ route('panel.quizzes.start', $quiz) }}">@csrf<x-ui.button type="submit">{{ __('Yeniden dene') }}</x-ui.button></form>
                @endif
                <x-ui.button :href="route('panel.watch', $course->slug)" variant="secondary">{{ __('Kursa dön') }}</x-ui.button>
            </div>
        </div>
        @if ($attemptsLeft !== null)<p class="mt-3 text-xs text-muted">{{ __('Kalan deneme hakkı: :n', ['n' => $attemptsLeft]) }}</p>@endif
        @if ($attempt->feedback)<div class="mt-4 rounded-md bg-paper p-3 text-sm"><span class="font-medium">{{ __('Eğitmen notu') }}:</span> {{ $attempt->feedback }}</div>@endif
    </x-ui.card>

    <ol class="mt-6 space-y-3">
        @foreach ($questions as $q)
            @php($row = $rows[$q->id] ?? null)
            @continue(! $row)
            @php($picked = collect($row->selected_option_ids ?? [])->map(fn ($v) => (int) $v))
            <li>
                <x-ui.card padding="p-4" class="space-y-2">
                    <div class="flex items-start justify-between gap-3">
                        <p class="font-medium">{{ $loop->iteration }}. {{ $q->body }}</p>
                        @if ($row->points_awarded === null)<x-ui.badge tone="warning">{{ __('Bekliyor') }}</x-ui.badge>
                        @elseif ($row->is_correct)<x-ui.badge tone="success">{{ __('Doğru') }} · {{ $row->points_awarded }}/{{ $q->points }}</x-ui.badge>
                        @else<x-ui.badge :tone="$row->points_awarded > 0 ? 'warning' : 'danger'">{{ $row->points_awarded > 0 ? __('Kısmen') : __('Yanlış') }} · {{ $row->points_awarded }}/{{ $q->points }}</x-ui.badge>@endif
                    </div>
                    @if ($q->type->hasOptions())
                        <ul class="space-y-1 text-sm">
                            @foreach ($q->options as $o)
                                @php($mine = $picked->contains($o->id))
                                <li @class([
                                    'flex items-start gap-2 rounded-md px-2 py-1',
                                    'bg-success-50 text-success font-medium' => $reveal && $o->is_correct,
                                    'bg-danger-50 text-danger' => $mine && ($reveal ? ! $o->is_correct : ! $row->is_correct),
                                ])>
                                    <span aria-hidden="true">{{ $mine ? '●' : '○' }}</span>
                                    <span>{{ $o->body }}@if ($mine)<span class="sr-only"> ({{ __('seçiminiz') }})</span>@endif @if ($reveal && $o->is_correct)<span class="text-xs"> · {{ __('doğru cevap') }}</span>@endif</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="whitespace-pre-line rounded-md bg-paper p-3 text-[0.95rem]">{{ $row->text_answer ?: __('(Boş)') }}</div>
                    @endif
                    @if ($row->feedback)<p class="text-sm"><span class="font-medium">{{ __('Geri bildirim') }}:</span> {{ $row->feedback }}</p>@endif
                    @if ($reveal && $q->explanation)<p class="text-sm text-muted">{{ $q->explanation }}</p>@endif
                </x-ui.card>
            </li>
        @endforeach
    </ol>
</x-layouts.panel>
