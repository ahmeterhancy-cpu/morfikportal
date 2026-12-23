{{--
    Kursun sınavları (öğrenci). Kullanım: @include('panel.quizzes._course-quizzes', ['course' => $course])
    İsteğe bağlı: 'lesson' => $lesson verilirse yalnız o derse bağlı sınavlar listelenir.
--}}
@php
    $grader = app(\App\Services\Learning\QuizGrader::class);
    $quizUser = auth()->user();
    $quizList = $course->quizzes->when(isset($lesson) && $lesson, fn ($c) => $c->where('lesson_id', $lesson->id))->sortBy('id');
@endphp
@if ($quizUser && $quizList->isNotEmpty())
    <section class="mt-8" aria-labelledby="kurs-sinavlari">
        <h2 id="kurs-sinavlari" class="text-xl">{{ __('Sınavlar') }}</h2>
        <ul class="mt-3 space-y-2">
            @foreach ($quizList as $quiz)
                @php($best = $grader->bestScore($quiz, $quizUser))
                @php($passedQuiz = $grader->hasPassed($quiz, $quizUser))
                @php($pendingQuiz = $quiz->attempts()->where('user_id', $quizUser->id)->where('status', \App\Enums\QuizAttemptStatus::PendingReview->value)->exists())
                @php($left = $grader->attemptsLeft($quiz, $quizUser))
                <li>
                    <a href="{{ url('/panel/sinavlar/'.$quiz->id) }}" class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-line bg-surface p-4 shadow-card transition-shadow hover:shadow-pop">
                        <span class="min-w-0">
                            <span class="block font-medium">{{ $quiz->title }}</span>
                            <span class="block text-sm text-muted">
                                {{ __('Geçme %:n', ['n' => $quiz->pass_score]) }}@if ($quiz->time_limit_minutes) · {{ __(':m dk', ['m' => $quiz->time_limit_minutes]) }}@endif
                                @if ($left !== null) · {{ __('Kalan hak: :n', ['n' => $left]) }}@endif
                                @if ($best !== null) · {{ __('En iyi: %:s', ['s' => $best]) }}@endif
                            </span>
                        </span>
                        @if ($passedQuiz)<x-ui.badge tone="success">{{ __('Geçildi') }}</x-ui.badge>
                        @elseif ($pendingQuiz)<x-ui.badge tone="warning">{{ __('Değerlendiriliyor') }}</x-ui.badge>
                        @else<span class="text-sm font-medium text-brand">{{ $best === null ? __('Başla') : __('Tekrar dene') }} →</span>@endif
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
