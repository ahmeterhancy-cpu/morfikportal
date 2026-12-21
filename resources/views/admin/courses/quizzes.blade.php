<x-layouts.admin :title="$course->title">
    @include('admin.partials.course-tabs', ['course' => $course, 'tab' => 'sinavlar'])
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    <div class="max-w-4xl space-y-6">
        @foreach ($course->quizzes as $quiz)
            <x-ui.card class="space-y-4">
                <form method="POST" action="{{ route('admin.curriculum.quiz.update', [$course, $quiz]) }}" class="flex flex-wrap items-end gap-3">@csrf @method('PUT')
                    <div class="min-w-48 flex-1"><x-ui.input name="title" :label="__('Sınav adı')" :value="$quiz->title" /></div>
                    <div class="w-32"><x-ui.input name="pass_score" type="number" :label="__('Geçme notu (%)')" :value="$quiz->pass_score" /></div>
                    <x-ui.button type="submit" variant="secondary">{{ __('Kaydet') }}</x-ui.button>
                </form>
                <ol class="space-y-3 text-sm">
                    @foreach ($quiz->questions as $q)
                        <li class="rounded-md border border-line p-3"><div class="flex items-start justify-between gap-3"><p class="font-medium">{{ $q->body }}</p><form method="POST" action="{{ route('admin.curriculum.question.destroy', [$course, $q]) }}">@csrf @method('DELETE')<button class="text-danger">{{ __('Sil') }}</button></form></div>
                            <ul class="mt-1 text-muted">@foreach ($q->options as $o)<li>{{ $o->is_correct ? '✓' : '○' }} {{ $o->body }}</li>@endforeach</ul></li>
                    @endforeach
                </ol>
                <details class="rounded-md border border-dashed border-line-strong"><summary class="cursor-pointer px-3 py-2.5 text-sm font-medium text-brand">+ {{ __('Soru ekle') }}</summary>
                    <form method="POST" action="{{ route('admin.curriculum.question.store', [$course, $quiz]) }}" class="space-y-3 border-t border-line p-3">@csrf
                        <x-ui.textarea name="body" :label="__('Soru')" rows="2" required />
                        @foreach (range(0, 3) as $i)
                            <div class="flex items-center gap-3"><input type="radio" name="correct" value="{{ $i }}" @checked($i === 0) class="size-4" aria-label="{{ __('Doğru seçenek') }}"><div class="flex-1"><x-ui.input name="options[{{ $i }}]" :placeholder="__('Seçenek :n', ['n' => $i + 1])" aria-label="{{ __('Seçenek :n', ['n' => $i + 1]) }}" /></div></div>
                        @endforeach
                        <p class="text-xs text-muted">{{ __('Doğru seçeneği soldaki düğmeyle işaretleyin; boş bırakılan seçenekler eklenmez.') }}</p>
                        <x-ui.button type="submit" size="sm">{{ __('Soruyu ekle') }}</x-ui.button>
                    </form>
                </details>
                <form method="POST" action="{{ route('admin.curriculum.quiz.destroy', [$course, $quiz]) }}" onsubmit="return confirm('{{ __('Sınav silinsin mi?') }}')">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Sınavı sil') }}</x-ui.button></form>
            </x-ui.card>
        @endforeach
        <x-ui.card><form method="POST" action="{{ route('admin.curriculum.quiz.store', $course) }}" class="flex flex-wrap items-end gap-3">@csrf
            <div class="min-w-48 flex-1"><x-ui.input name="title" :label="__('Yeni sınav adı')" required /></div>
            <div class="w-32"><x-ui.input name="pass_score" type="number" :label="__('Geçme notu (%)')" value="70" /></div>
            <x-ui.button type="submit">{{ __('Sınav ekle') }}</x-ui.button>
        </form></x-ui.card>
    </div>
</x-layouts.admin>
