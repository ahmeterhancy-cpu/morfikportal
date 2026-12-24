<x-layouts.panel :title="$quiz->title">
    <a href="{{ route('panel.watch', $course->slug) }}" class="text-sm text-muted hover:text-ink">← {{ $course->title }}</a>
    <h1 class="mt-2 text-2xl md:text-3xl">{{ $quiz->title }}</h1>
    @if ($errors->any())<x-ui.alert tone="danger" class="mt-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            @if ($quiz->description)<p class="whitespace-pre-line text-[0.95rem]">{{ $quiz->description }}</p>@endif
            <dl @class(['grid grid-cols-2 gap-4 text-sm sm:grid-cols-4', 'mt-5' => $quiz->description])>
                <div><dt class="text-muted">{{ __('Soru') }}</dt><dd class="mt-0.5 text-lg font-semibold">{{ $questionCount }}</dd></div>
                <div><dt class="text-muted">{{ __('Geçme notu') }}</dt><dd class="mt-0.5 text-lg font-semibold">%{{ $quiz->pass_score }}</dd></div>
                <div><dt class="text-muted">{{ __('Süre') }}</dt><dd class="mt-0.5 text-lg font-semibold">{{ $quiz->time_limit_minutes ? __(':m dk', ['m' => $quiz->time_limit_minutes]) : __('Süresiz') }}</dd></div>
                <div><dt class="text-muted">{{ __('Kalan hak') }}</dt><dd class="mt-0.5 text-lg font-semibold">{{ $attemptsLeft === null ? __('Sınırsız') : $attemptsLeft }}</dd></div>
            </dl>
            <div class="mt-6 flex flex-wrap items-center gap-3">
                @if ($open)
                    <x-ui.button :href="route('panel.quizzes.take', $open)">{{ __('Sınava devam et') }}</x-ui.button>
                @elseif ($canStart && $questionCount > 0)
                    <form method="POST" action="{{ route('panel.quizzes.start', $quiz) }}">@csrf
                        <x-ui.button type="submit">{{ $finished->isEmpty() ? __('Sınava başla') : __('Yeniden dene') }}</x-ui.button>
                    </form>
                @elseif ($questionCount === 0)
                    <p class="text-sm text-muted">{{ __('Bu sınavda henüz soru yok.') }}</p>
                @else
                    <p class="text-sm text-muted">{{ __('Deneme hakkınız kalmadı.') }}</p>
                @endif
                @if ($quiz->time_limit_minutes && ! $open)<p class="text-sm text-muted">{{ __('Süre başlatınca işlemeye başlar.') }}</p>@endif
            </div>
        </x-ui.card>

        <x-ui.card>
            <h2 class="text-lg">{{ __('Sonuçlarım') }}</h2>
            @if ($best !== null)<p class="mt-1 text-sm text-muted">{{ __('En iyi: %:s', ['s' => $best]) }} @if ($passed)<x-ui.badge tone="success">{{ __('Geçildi') }}</x-ui.badge>@endif</p>@endif
            @if ($finished->isEmpty())
                <p class="mt-3 text-sm text-muted">{{ __('Henüz deneme yok.') }}</p>
            @else
                <ul class="mt-3 divide-y divide-line text-sm">
                    @foreach ($finished as $a)
                        <li><a href="{{ route('panel.quizzes.result', $a) }}" class="flex items-center justify-between gap-2 py-2 hover:text-brand">
                            <span>{{ tr_date($a->completed_at) }} {{ $a->completed_at?->format('H:i') }}</span>
                            @if ($a->isPending())<x-ui.badge tone="warning">{{ __('Değerlendiriliyor') }}</x-ui.badge>
                            @else<span class="flex items-center gap-2"><span class="tabular-nums">%{{ $a->score }}</span><x-ui.badge :tone="$a->passed ? 'success' : 'neutral'">{{ $a->passed ? __('Geçti') : __('Kaldı') }}</x-ui.badge></span>@endif
                        </a></li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>
</x-layouts.panel>
