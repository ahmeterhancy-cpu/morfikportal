<x-layouts.admin :title="__('Deneme · :n', ['n' => $attempt->user?->name])" :subtitle="$quiz->title.' — '.$quiz->course?->title">
    <x-slot:actions>
        <x-ui.button :href="route('admin.quizzes.attempts', $quiz)" variant="secondary" size="sm">{{ __('Denemeler') }}</x-ui.button>
    </x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="max-w-4xl">
        <x-ui.card class="flex flex-wrap items-center gap-x-6 gap-y-2" padding="p-4">
            <p class="text-2xl font-semibold tabular-nums">%{{ $attempt->score }}</p>
            <p class="text-sm text-muted">{{ __(':e / :t puan', ['e' => $attempt->points_earned, 't' => $attempt->points_total]) }} · {{ __('Geçme %:n', ['n' => $quiz->pass_score]) }}</p>
            @if ($attempt->isPending())<x-ui.badge tone="warning">{{ $attempt->status->label() }}</x-ui.badge>
            @else<x-ui.badge :tone="$attempt->passed ? 'success' : 'danger'">{{ $attempt->passed ? __('Geçti') : __('Kaldı') }}</x-ui.badge>@endif
            <p class="text-sm text-muted sm:ml-auto">{{ tr_date($attempt->completed_at) }} {{ $attempt->completed_at?->format('H:i') }}@if ($attempt->grader) · {{ __('Puanlayan: :n', ['n' => $attempt->grader->name]) }}@endif</p>
        </x-ui.card>

        <form method="POST" action="{{ route('admin.quizzes.attempts.grade', $attempt) }}" class="mt-6 space-y-3">@csrf @method('PUT')
            @foreach ($questions as $q)
                @php($row = $rows[$q->id] ?? null)
                @php($picked = collect($row?->selected_option_ids ?? [])->map(fn ($v) => (int) $v))
                <x-ui.card padding="p-4" class="space-y-2">
                    <div class="flex items-start justify-between gap-3">
                        <p class="font-medium"><span class="text-muted">{{ $loop->iteration }}.</span> {{ $q->body }}</p>
                        @if (! $row)<x-ui.badge>{{ __('Sonradan eklendi') }}</x-ui.badge>
                        @elseif ($row->points_awarded === null)<x-ui.badge tone="warning">{{ __('Bekliyor') }}</x-ui.badge>
                        @else<x-ui.badge :tone="$row->is_correct ? 'success' : ($row->points_awarded > 0 ? 'warning' : 'danger')">{{ $row->points_awarded }}/{{ $q->points }}</x-ui.badge>@endif
                    </div>
                    @if ($q->type->hasOptions())
                        <ul class="space-y-0.5 text-sm">
                            @foreach ($q->options as $o)
                                <li @class(['font-medium text-success' => $o->is_correct, 'text-danger' => ! $o->is_correct && $picked->contains($o->id), 'text-muted' => ! $o->is_correct && ! $picked->contains($o->id)])>
                                    {{ $picked->contains($o->id) ? '●' : '○' }} {{ $o->body }} @if ($o->is_correct)<span class="text-xs">· {{ __('doğru') }}</span>@endif
                                </li>
                            @endforeach
                        </ul>
                    @elseif ($row)
                        <div class="whitespace-pre-line rounded-md bg-paper p-3 text-[0.95rem]">{{ $row->text_answer ?: __('(Boş)') }}</div>
                        <div class="grid gap-3 sm:grid-cols-[8rem_1fr]">
                            <x-ui.input name="points[{{ $row->id }}]" type="number" min="0" :max="$q->points" :label="__('Puan (en çok :n)', ['n' => $q->points])" :value="$row->points_awarded" />
                            <x-ui.input name="feedback[{{ $row->id }}]" :label="__('Geri bildirim')" :value="$row->feedback" />
                        </div>
                    @endif
                    @if ($q->explanation)<p class="text-xs text-muted">{{ __('Açıklama') }}: {{ $q->explanation }}</p>@endif
                </x-ui.card>
            @endforeach

            @can('grade', $quiz)
                <x-ui.card padding="p-4" class="space-y-3">
                    <x-ui.textarea name="overall" :label="__('Genel geri bildirim')" rows="2">{{ $attempt->feedback }}</x-ui.textarea>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.button type="submit">{{ __('Puanı kaydet') }}</x-ui.button>
                        <x-ui.button type="submit" variant="ghost" form="regrade-form">{{ __('Yeniden puanla') }}</x-ui.button>
                    </div>
                </x-ui.card>
            @endcan
        </form>
        <form id="regrade-form" method="POST" action="{{ route('admin.quizzes.attempts.regrade', $attempt) }}" class="hidden">@csrf</form>
    </div>
</x-layouts.admin>
