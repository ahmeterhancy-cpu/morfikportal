<x-layouts.admin :title="$course->title">
    @include('admin.partials.course-tabs', ['course' => $course, 'tab' => 'sinavlar'])
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    <div class="max-w-4xl space-y-4">
        @forelse ($course->quizzes as $quiz)
            <x-ui.card padding="p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <a href="{{ route('admin.quizzes.edit', $quiz) }}" class="text-lg font-medium hover:text-brand">{{ $quiz->title }}</a>
                        <p class="mt-0.5 text-sm text-muted">
                            {{ __(':n soru', ['n' => $quiz->questions_count]) }} · {{ __('Geçme %:n', ['n' => $quiz->pass_score]) }}
                            @if ($quiz->time_limit_minutes) · {{ __(':m dk', ['m' => $quiz->time_limit_minutes]) }}@endif
                            @if ($quiz->max_attempts) · {{ __(':n hak', ['n' => $quiz->max_attempts]) }}@endif
                            @if ($quiz->lesson_id && ($l = $course->lessons->firstWhere('id', $quiz->lesson_id))) · {{ $l->title }}@endif
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        @if ($quiz->pending_count)<x-ui.badge tone="warning">{{ __(':n bekleyen', ['n' => $quiz->pending_count]) }}</x-ui.badge>@endif
                        <x-ui.button :href="route('admin.quizzes.attempts', $quiz)" variant="ghost" size="sm">{{ __('Denemeler') }}</x-ui.button>
                        <x-ui.button :href="route('admin.quizzes.edit', $quiz)" variant="secondary" size="sm">{{ __('Düzenle') }}</x-ui.button>
                    </div>
                </div>
                @if ($quiz->questions->isNotEmpty())
                    <ol class="mt-3 list-decimal space-y-0.5 pl-5 text-sm text-muted">
                        @foreach ($quiz->questions->take(5) as $q)<li>{{ $q->body }}</li>@endforeach
                        @if ($quiz->questions->count() > 5)<li class="list-none">{{ __('+:n soru daha', ['n' => $quiz->questions->count() - 5]) }}</li>@endif
                    </ol>
                @endif
            </x-ui.card>
        @empty
            <x-ui.empty :title="__('Bu kursta sınav yok')" />
        @endforelse

        <x-ui.card padding="p-4"><form method="POST" action="{{ route('admin.curriculum.quiz.store', $course) }}" class="flex flex-wrap items-end gap-3">@csrf
            <div class="min-w-48 flex-1"><x-ui.input name="title" :label="__('Yeni sınav adı')" required /></div>
            <div class="w-32"><x-ui.input name="pass_score" type="number" min="1" max="100" :label="__('Geçme notu (%)')" value="70" /></div>
            <x-ui.button type="submit">{{ __('Sınav ekle') }}</x-ui.button>
        </form></x-ui.card>
    </div>
</x-layouts.admin>
