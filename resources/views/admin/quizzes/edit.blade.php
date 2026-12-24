<x-layouts.admin :title="$quiz->title" :subtitle="$course->title">
    <x-slot:actions>
        <x-ui.button :href="route('admin.imports.create', ['type' => 'sinav-sorulari', 'sinav' => $quiz->id])" variant="secondary" size="sm">{{ __('İçe aktar') }}</x-ui.button>
        <x-ui.button :href="route('admin.quizzes.attempts', $quiz)" variant="secondary" size="sm">{{ __('Denemeler') }}</x-ui.button>
        <x-ui.button :href="route('admin.curriculum.quiz.index', $course)" variant="ghost" size="sm" class="hidden sm:inline-flex">{{ __('Kursun sınavları') }}</x-ui.button>
    </x-slot:actions>

    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="max-w-4xl">
        <x-admin.section :title="__('Ayarlar')" icon="settings" id="ayarlar">
            <form method="POST" action="{{ route('admin.quizzes.update', $quiz) }}" class="space-y-4">@csrf @method('PUT')
                <div class="grid gap-4 sm:grid-cols-[1fr_9rem]">
                    <x-ui.input name="title" :label="__('Sınav adı')" :value="$quiz->title" required />
                    <x-ui.input name="pass_score" type="number" min="1" max="100" :label="__('Geçme notu (%)')" :value="$quiz->pass_score" required />
                </div>
                <x-ui.textarea name="description" :label="__('Açıklama')" rows="2">{{ $quiz->description }}</x-ui.textarea>
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-ui.input name="time_limit_minutes" type="number" min="1" max="600" :label="__('Süre (dk)')" :value="$quiz->time_limit_minutes" :placeholder="__('Süresiz')" />
                    <x-ui.input name="max_attempts" type="number" min="1" max="100" :label="__('Deneme hakkı')" :value="$quiz->max_attempts" :placeholder="__('Sınırsız')" />
                    <x-ui.select name="show_answers" :label="__('Doğru cevaplar')" :options="\App\Enums\QuizShowAnswers::options()" :value="$quiz->show_answers->value" />
                </div>
                <x-ui.select name="lesson_id" :label="__('Bağlı ders')" :options="$course->lessons->sortBy('sort_order')->pluck('title', 'id')" :value="$quiz->lesson_id" :placeholder="__('Kurs geneli')" />
                <div class="divide-y divide-line border-y border-line">
                    <x-ui.switch name="shuffle_questions" :checked="$quiz->shuffle_questions">{{ __('Soruları karıştır') }}</x-ui.switch>
                    <x-ui.switch name="shuffle_options" :checked="$quiz->shuffle_options">{{ __('Seçenekleri karıştır') }}</x-ui.switch>
                </div>
                <x-ui.button type="submit">{{ __('Kaydet') }}</x-ui.button>
            </form>
        </x-admin.section>

        <x-admin.section :title="__('Sorular')" :description="__(':n soru · :p puan', ['n' => $questions->count(), 'p' => $questions->sum('points')])" icon="help" id="sorular">
            @if ($questions->isEmpty())
                <p class="text-sm text-muted">{{ __('Henüz soru yok.') }}</p>
            @else
                <div x-data="{
                        dragging: null, state: '',
                        ids() { return [...this.$refs.list.children].map(li => Number(li.dataset.id)) },
                        renumber() { [...this.$refs.list.children].forEach((li, i) => li.querySelector('[data-num]').textContent = i + 1) },
                        move(li, dir) {
                            const sib = dir < 0 ? li.previousElementSibling : li.nextElementSibling;
                            if (! sib) return;
                            dir < 0 ? sib.before(li) : sib.after(li);
                            this.save();
                            this.$nextTick(() => li.querySelector(dir < 0 ? '[data-move=up]' : '[data-move=down]')?.focus());
                        },
                        over(e, li) {
                            if (! this.dragging || this.dragging === li) return;
                            const r = li.getBoundingClientRect();
                            e.clientY < r.top + r.height / 2 ? li.before(this.dragging) : li.after(this.dragging);
                        },
                        save() {
                            this.renumber(); this.state = 'saving';
                            fetch(@js(route('admin.quizzes.questions.reorder', $quiz)), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) }, body: JSON.stringify({ ids: this.ids() }) })
                                .then(r => this.state = r.ok ? 'saved' : 'error').catch(() => this.state = 'error');
                        },
                    }">
                    <p class="mb-2 h-5 text-xs" aria-live="polite">
                        <span x-show="state === 'saved'" x-cloak class="text-success">{{ __('Sıra kaydedildi.') }}</span>
                        <span x-show="state === 'error'" x-cloak class="text-danger">{{ __('Sıra kaydedilemedi.') }}</span>
                    </p>
                    <ol x-ref="list" class="space-y-2">
                        @foreach ($questions as $q)
                            <li data-id="{{ $q->id }}" x-data="{ editing: false }" :draggable="! editing" x-on:close-edit="editing = false"
                                x-on:dragstart="dragging = $el; $el.classList.add('opacity-50')" x-on:dragend="$el.classList.remove('opacity-50'); dragging = null; save()"
                                x-on:dragover.prevent="over($event, $el)"
                                class="rounded-md border border-line bg-surface">
                                <div class="flex items-start gap-2 p-3" x-show="! editing">
                                    <span class="mt-0.5 cursor-grab select-none text-muted" title="{{ __('Sürükleyerek sırala') }}" aria-hidden="true">⋮⋮</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium"><span data-num>{{ $loop->iteration }}</span>. {{ $q->body }}</p>
                                        <p class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-muted">
                                            <x-ui.badge>{{ $q->type->label() }}</x-ui.badge>
                                            <span>{{ __(':n puan', ['n' => $q->points]) }}</span>
                                            @if ($q->explanation)<span>· {{ __('açıklamalı') }}</span>@endif
                                        </p>
                                        @if ($q->type->hasOptions())
                                            <ul class="mt-2 space-y-0.5 text-sm text-muted">
                                                @foreach ($q->options as $o)<li @class(['font-medium text-success' => $o->is_correct])>{{ $o->is_correct ? '✓' : '○' }} {{ $o->body }}</li>@endforeach
                                            </ul>
                                        @endif
                                    </div>
                                    <div class="flex shrink-0 items-center gap-0.5">
                                        <button type="button" data-move="up" x-on:click="move($el.closest('li'), -1)" class="grid size-8 place-items-center rounded-md text-muted hover:bg-paper hover:text-ink" aria-label="{{ __('Yukarı taşı') }}">↑</button>
                                        <button type="button" data-move="down" x-on:click="move($el.closest('li'), 1)" class="grid size-8 place-items-center rounded-md text-muted hover:bg-paper hover:text-ink" aria-label="{{ __('Aşağı taşı') }}">↓</button>
                                        <button type="button" x-on:click="editing = true" class="rounded-md px-2 py-1 text-sm text-brand hover:bg-brand-50">{{ __('Düzenle') }}</button>
                                        <form method="POST" action="{{ route('admin.quizzes.questions.destroy', [$quiz, $q]) }}" onsubmit="return confirm(@js(__('Soru silinsin mi?')))">@csrf @method('DELETE')<button class="rounded-md px-2 py-1 text-sm text-danger hover:bg-danger-50">{{ __('Sil') }}</button></form>
                                    </div>
                                </div>
                                <div x-show="editing" x-cloak class="border-t border-line p-4">
                                    @include('admin.quizzes._question-form', ['action' => route('admin.quizzes.questions.update', [$quiz, $q]), 'method' => 'PUT', 'question' => $q])
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif

            <details class="mt-4 rounded-md border border-dashed border-line-strong" @if ($questions->isEmpty() || old('body')) open @endif>
                <summary class="cursor-pointer px-3 py-2.5 text-sm font-medium text-brand">+ {{ __('Soru ekle') }}</summary>
                <div class="border-t border-line p-4">
                    @include('admin.quizzes._question-form', ['action' => route('admin.quizzes.questions.store', $quiz), 'method' => 'POST', 'question' => null])
                </div>
            </details>
        </x-admin.section>

        @if ($sources->isNotEmpty())
            <x-admin.section :title="__('Başka sınavdan soru kopyala')" icon="repeat" id="kopyala">
                <form method="GET" action="{{ route('admin.quizzes.edit', $quiz) }}#kopyala" class="flex flex-wrap items-end gap-2">
                    <div class="min-w-56 flex-1"><x-ui.select name="kaynak" :label="__('Kaynak sınav')" :options="$sources->mapWithKeys(fn ($s) => [$s->id => $s->title.' — '.$s->course?->title.' ('.$s->questions_count.')'])" :value="$source?->id" :placeholder="__('Seçin')" /></div>
                    <x-ui.button type="submit" variant="secondary">{{ __('Soruları göster') }}</x-ui.button>
                </form>
                @if ($source)
                    <form method="POST" action="{{ route('admin.quizzes.questions.copy', $quiz) }}" class="mt-4" x-data="{ all: false }">@csrf
                        <input type="hidden" name="source_quiz_id" value="{{ $source->id }}">
                        <label class="flex items-center gap-2 border-b border-line pb-2 text-sm font-medium"><input type="checkbox" x-model="all" x-on:change="$root.querySelectorAll('[data-pick]').forEach(c => c.checked = all)" class="size-4 rounded border-line-strong text-brand"> {{ __('Tümünü seç') }}</label>
                        <ul class="max-h-80 divide-y divide-line overflow-y-auto">
                            @foreach ($sourceQuestions as $sq)
                                <li><label class="flex items-start gap-2 py-2 text-sm"><input type="checkbox" name="question_ids[]" value="{{ $sq->id }}" data-pick class="mt-0.5 size-4 rounded border-line-strong text-brand"> <span class="min-w-0 flex-1">{{ $sq->body }} <span class="text-xs text-muted">· {{ $sq->type->label() }} · {{ $sq->points }}</span></span></label></li>
                            @endforeach
                        </ul>
                        <x-ui.button type="submit" size="sm" class="mt-3">{{ __('Seçilenleri kopyala') }}</x-ui.button>
                    </form>
                @endif
            </x-admin.section>
        @endif

        <form method="POST" action="{{ route('admin.quizzes.destroy', $quiz) }}" class="mt-8" onsubmit="return confirm(@js(__('Sınav ve tüm denemeleri silinsin mi?')))">@csrf @method('DELETE')
            <x-ui.button type="submit" variant="danger" size="sm">{{ __('Sınavı sil') }}</x-ui.button>
        </form>
    </div>
</x-layouts.admin>
