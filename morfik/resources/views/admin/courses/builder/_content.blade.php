{{-- 2 · Müfredat / Oturumlar: mevcut düzenleyiciler (kendi formlarıyla anında kaydeder) --}}
@if ($course->hasCurriculum())
    <section aria-labelledby="kb-curriculum" class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="kb-curriculum" class="text-base font-semibold">{{ __('Müfredat') }}</h2>
            <a href="{{ route('admin.curriculum.show', $course) }}" class="text-sm text-brand hover:underline">{{ __('Tam sayfada aç') }}</a>
        </div>
        @include('admin.courses._curriculum-editor', ['course' => $course, 'orphans' => $orphans])
    </section>

    <section class="max-w-4xl rounded-lg border border-line bg-surface p-4 shadow-card" aria-labelledby="kb-quizzes">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="kb-quizzes" class="text-base font-semibold">{{ __('Sınavlar') }} <span class="text-sm font-normal text-muted">({{ $course->quizzes->count() }})</span></h2>
            <x-ui.button :href="route('admin.curriculum.quiz.index', $course)" variant="secondary" size="sm">{{ __('Sınavları yönet') }}</x-ui.button>
        </div>
        @if ($course->quizzes->isNotEmpty())
            <ul class="mt-3 divide-y divide-line text-sm">
                @foreach ($course->quizzes as $quiz)
                    <li class="flex items-center justify-between gap-3 py-2"><a href="{{ route('admin.quizzes.edit', $quiz) }}" class="min-w-0 truncate text-brand hover:underline">{{ $quiz->title }}</a><span class="shrink-0 text-muted">{{ __('Geçme: %:n', ['n' => $quiz->pass_score]) }}</span></li>
                @endforeach
            </ul>
        @endif
    </section>
@endif

@if ($course->hasSessions())
    <section aria-labelledby="kb-sessions" class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="kb-sessions" class="text-base font-semibold">{{ __('Oturumlar') }}</h2>
            <a href="{{ route('admin.events.sessions', $course) }}" class="text-sm text-brand hover:underline">{{ __('Tam sayfada aç') }}</a>
        </div>
        @include('admin.events._sessions-editor', ['course' => $course, 'sessions' => $sessions])
    </section>
@endif
