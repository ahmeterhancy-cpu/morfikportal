<x-layouts.panel :title="$quiz->title">
    <form method="POST" action="{{ route('panel.quizzes.submit', $attempt) }}" x-ref="form"
        x-data="{
            left: @js($secondsLeft), total: {{ $questions->count() }}, answered: 0, sending: false, key: 'mp-quiz-{{ $attempt->id }}',
            init() {
                this.restore(); this.count();
                if (this.left !== null) {
                    const end = Date.now() + this.left * 1000;
                    const tick = setInterval(() => {
                        this.left = Math.max(0, Math.round((end - Date.now()) / 1000));
                        if (this.left <= 0) { clearInterval(tick); this.send() }
                    }, 1000);
                }
            },
            fmt(s) { const m = Math.floor(s / 60), r = s % 60; return (m >= 60 ? Math.floor(m / 60) + ':' + String(m % 60).padStart(2, '0') : m) + ':' + String(r).padStart(2, '0') },
            count() { this.answered = [...this.$root.querySelectorAll('[data-q]')].filter(f => f.querySelector('input:checked') || [...f.querySelectorAll('textarea')].some(t => t.value.trim() !== '')).length },
            store() {
                const data = {};
                new FormData(this.$refs.form).forEach((v, k) => { if (k.startsWith('answers')) (data[k] ??= []).push(v) });
                try { localStorage.setItem(this.key, JSON.stringify(data)) } catch (e) {}
            },
            restore() {
                let data = null;
                try { data = JSON.parse(localStorage.getItem(this.key) || 'null') } catch (e) {}
                if (! data) return;
                Object.entries(data).forEach(([name, values]) => this.$root.querySelectorAll(`[name='${CSS.escape(name)}']`).forEach(el => {
                    if (el.type === 'radio' || el.type === 'checkbox') el.checked = values.includes(el.value); else el.value = values[0] ?? '';
                }));
            },
            send() { if (this.sending) return; this.sending = true; try { localStorage.removeItem(this.key) } catch (e) {} this.$refs.form.submit() },
        }"
        x-on:change="store(); count()" x-on:input.debounce.500ms="store(); count()" x-on:submit.prevent="send()">
        @csrf
        <div class="sticky top-0 z-20 -mx-4 flex flex-wrap items-center justify-between gap-3 border-b border-line bg-surface/95 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-lg sm:border">
            <div class="min-w-0">
                <h1 class="truncate text-lg font-semibold">{{ $quiz->title }}</h1>
                <p class="text-xs text-muted">{{ $course->title }} · {{ __(':n. deneme', ['n' => $attemptNo]) }} · <span x-text="answered">0</span>/{{ $questions->count() }} {{ __('cevaplandı') }}</p>
            </div>
            @if ($secondsLeft !== null)
                <p class="rounded-md px-3 py-1.5 font-mono text-lg tabular-nums" :class="left <= 60 ? 'bg-danger-50 text-danger' : 'bg-paper text-ink'" role="timer" aria-live="off">
                    <span class="sr-only">{{ __('Kalan süre') }}</span><span x-text="fmt(left)">{{ gmdate('i:s', min($secondsLeft, 3599)) }}</span>
                </p>
            @endif
        </div>

        <ol class="mt-6 space-y-4">
            @foreach ($questions as $q)
                <li>
                    <x-ui.card>
                        <fieldset data-q="{{ $q->id }}">
                            <legend class="flex w-full items-start justify-between gap-3 font-medium">
                                <span>{{ $loop->iteration }}. {{ $q->body }}</span>
                                <span class="shrink-0 text-xs font-normal text-muted">{{ __(':n puan', ['n' => $q->points]) }}</span>
                            </legend>
                            @switch($q->type)
                                @case(\App\Enums\QuestionType::Open)
                                    <textarea name="answers[{{ $q->id }}]" rows="4" maxlength="10000" aria-label="{{ __('Cevabınız') }}" class="mt-3 block w-full rounded-md border border-line-strong bg-surface px-3.5 py-2.5 text-base focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none"></textarea>
                                    @break
                                @case(\App\Enums\QuestionType::Multiple)
                                    <p class="mt-1 text-xs text-muted">{{ __('Birden çok doğru olabilir.') }}</p>
                                    @foreach ($q->options as $o)
                                        <label class="mt-2 flex cursor-pointer items-start gap-3 rounded-md border border-line px-3 py-2.5 text-[0.95rem] has-checked:border-brand has-checked:bg-brand-50"><input type="checkbox" name="answers[{{ $q->id }}][]" value="{{ $o->id }}" class="mt-0.5 size-4 rounded border-line-strong text-brand"> {{ $o->body }}</label>
                                    @endforeach
                                    @break
                                @default
                                    @foreach ($q->options as $o)
                                        <label class="mt-2 flex cursor-pointer items-start gap-3 rounded-md border border-line px-3 py-2.5 text-[0.95rem] has-checked:border-brand has-checked:bg-brand-50"><input type="radio" name="answers[{{ $q->id }}]" value="{{ $o->id }}" class="mt-0.5 size-4 border-line-strong text-brand"> {{ $o->body }}</label>
                                    @endforeach
                            @endswitch
                        </fieldset>
                    </x-ui.card>
                </li>
            @endforeach
        </ol>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <x-ui.button type="submit" x-bind:disabled="sending">{{ __('Sınavı gönder') }}</x-ui.button>
            <p class="text-sm text-muted" x-show="answered < total" x-cloak>{{ __('Cevapsız sorular yanlış sayılır.') }}</p>
        </div>
    </form>
</x-layouts.panel>
