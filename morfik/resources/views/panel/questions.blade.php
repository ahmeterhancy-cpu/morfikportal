@php($tones = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'neutral'])
<x-layouts.panel :title="__('Soru & Cevap')">
    <h1 class="text-3xl">{{ __('Soru & Cevap') }}</h1>
    @if (session('status'))<x-ui.alert tone="success" class="mt-4">{{ session('status') }}</x-ui.alert>@endif

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-3 lg:col-span-2">
            @forelse ($questions as $q)
                <article id="soru-{{ $q->id }}" @class(['rounded-lg border bg-surface p-4 shadow-card', 'border-brand' => $selected === $q->id, 'border-line' => $selected !== $q->id])>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="min-w-0 text-sm text-muted">{{ $q->course?->title }}@if ($q->lesson) · {{ $q->lesson->title }}@endif · {{ $q->created_at->format('d.m.Y H:i') }}</p>
                        @if ($q->answers->isNotEmpty())<x-ui.badge tone="success">{{ __('Yanıtlandı') }}</x-ui.badge>
                        @elseif ($q->status->value === 'rejected')<x-ui.badge>{{ __('Yayınlanmadı') }}</x-ui.badge>
                        @else<x-ui.badge tone="warning">{{ __('Yanıt bekliyor') }}</x-ui.badge>@endif
                    </div>
                    <p class="mt-2 whitespace-pre-line break-words font-medium">{{ $q->body }}</p>
                    @foreach ($q->answers as $a)
                        <div class="mt-3 border-l-2 border-brand pl-3 text-[0.95rem]"><p class="whitespace-pre-line break-words">{{ $a->body }}</p><p class="mt-1 text-xs text-muted">{{ $a->user?->name }} · {{ $a->created_at->format('d.m.Y H:i') }}</p></div>
                    @endforeach
                </article>
            @empty
                <x-ui.empty :title="__('Henüz soru sormadınız')" :text="__('Eğitimlerinizle ilgili sorularınızı buradan eğitmene iletebilirsiniz.')" />
            @endforelse
            {{ $questions->links() }}
        </div>

        <x-ui.card class="h-fit">
            <h2 class="text-xl">{{ __('Yeni soru') }}</h2>
            @if ($courses->isEmpty())
                <p class="mt-3 text-sm text-muted">{{ __('Soru sorabilmek için bir eğitime kayıtlı olmalısınız.') }}</p>
            @else
                <form method="POST" action="{{ route('panel.questions.store') }}" class="mt-4 space-y-4" x-data="{ course: @js((string) (old('course_id', $preselect) ?? '')), lessons: @js($lessonMap) }">
                    @csrf
                    <div>
                        <x-ui.label for="q-course">{{ __('Eğitim') }}</x-ui.label>
                        <select id="q-course" name="course_id" x-model="course" required class="block h-11 w-full rounded-md border border-line-strong bg-surface px-3 text-base">
                            <option value="">{{ __('Seçin') }}</option>
                            @foreach ($courses as $c)<option value="{{ $c->id }}" @selected((string) old('course_id', $preselect) === (string) $c->id)>{{ $c->title }}</option>@endforeach
                        </select>
                        @error('course_id')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div x-show="course && (lessons[course] || []).length" x-cloak>
                        <x-ui.label for="q-lesson">{{ __('Ders (isteğe bağlı)') }}</x-ui.label>
                        <select id="q-lesson" name="lesson_id" class="block h-11 w-full rounded-md border border-line-strong bg-surface px-3 text-base">
                            <option value="">{{ __('Genel soru') }}</option>
                            <template x-for="l in (lessons[course] || [])" :key="l.id"><option :value="l.id" x-text="l.title"></option></template>
                        </select>
                    </div>
                    <x-ui.textarea name="body" :label="__('Sorunuz')" rows="5" required />
                    <x-ui.button type="submit" class="w-full">{{ __('Gönder') }}</x-ui.button>
                </form>
            @endif
        </x-ui.card>
    </div>
</x-layouts.panel>
