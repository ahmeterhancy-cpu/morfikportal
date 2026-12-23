@php
    $watchUrl = fn ($l, array $q = []) => route('panel.watch', $course->slug).'?'.http_build_query(['ders' => $l->id] + $q);
    $isDone = $lesson && in_array($lesson->id, $done, true);
    $hm = function (int $sec) {
        $h = intdiv($sec, 3600); $m = (int) ceil(($sec % 3600) / 60);
        if ($m === 60) { $h++; $m = 0; }
        return $h ? __(':h sa :m dk', ['h' => $h, 'm' => $m]) : __(':m dk', ['m' => max(1, $m)]);
    };
    $check = '<svg class="size-3" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 6l3 3 5-6"/></svg>';
    $lock = '<svg class="size-3" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="2.5" y="5.5" width="7" height="5" rx="1"/><path d="M4 5.5V4a2 2 0 014 0v1.5"/></svg>';
@endphp
<x-layouts.panel :title="$course->title">
    <div x-data="morfikPlayer(@js([
        'provider' => $provider, 'hasEmbed' => (bool) $embed, 'start' => $position, 'done' => $isDone,
        'positionUrl' => $lesson ? route('panel.lesson.position', $lesson->id) : null, 'token' => csrf_token(),
        'nextUrl' => $next ? $watchUrl($next) : null, 'prevUrl' => $prev ? $watchUrl($prev) : null,
        'reloadUrl' => $lesson ? $watchUrl($lesson) : null, 'percent' => $summary['percent'], 'doneCount' => $summary['done'],
    ]))" x-on:keydown.window="key($event)">
        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
            <h1 class="min-w-0 text-2xl md:text-3xl">{{ $course->title }}</h1>
            <p class="text-sm text-muted">
                <span x-text="doneCount">{{ $summary['done'] }}</span> / {{ __(':t ders', ['t' => $summary['total']]) }} · %<span x-text="percent">{{ $summary['percent'] }}</span>
                @if ($remaining > 0) · {{ __(':s kaldı', ['s' => $hm($remaining)]) }}@endif
            </p>
        </div>
        <p class="sr-only">{{ __(':d / :t ders · %:p', ['d' => $summary['done'], 't' => $summary['total'], 'p' => $summary['percent']]) }}</p>
        <div class="mt-3 h-2 w-full overflow-hidden rounded-sm bg-line" role="progressbar" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="percent" aria-valuenow="{{ $summary['percent'] }}">
            <div class="h-full bg-brand transition-[width]" :style="`width: ${percent}%`" style="width: {{ $summary['percent'] }}%"></div>
        </div>
        @if (session('status'))<x-ui.alert tone="success" class="mt-4">{{ session('status') }}</x-ui.alert>@endif
        @if (session('quiz_failed'))<x-ui.alert tone="warning" class="mt-4">{{ session('quiz_failed') }}</x-ui.alert>@endif
        @if ($errors->any())<x-ui.alert tone="danger" class="mt-4">{{ $errors->first() }}</x-ui.alert>@endif
        <x-ui.alert tone="success" class="mt-4" x-show="autoDone" x-cloak>{{ __('Ders tamamlandı.') }}</x-ui.alert>

        <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
            {{-- Ders listesi: mobilde açılır panel, geniş ekranda yan sütun --}}
            <aside class="order-first min-w-0 xl:order-last" x-data="{ open: false }">
                <button type="button" class="flex w-full items-center justify-between gap-3 rounded-lg border border-line bg-surface px-4 py-3 text-sm font-medium xl:hidden" x-on:click="open = !open" :aria-expanded="open" aria-controls="ders-listesi">
                    <span>{{ __('Ders listesi') }} <span class="text-muted">({{ $summary['done'] }}/{{ $summary['total'] }})</span></span>
                    <svg class="size-5 shrink-0 transition-transform" :class="open && 'rotate-180'" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 8l5 5 5-5"/></svg>
                </button>
                <nav id="ders-listesi" aria-label="{{ __('Ders listesi') }}" class="mt-2 overflow-hidden rounded-lg border border-line bg-surface xl:sticky xl:top-6 xl:mt-0 xl:block xl:max-h-[calc(100dvh-3rem)] xl:overflow-y-auto" :class="open ? '' : 'max-xl:hidden'">
                    @foreach ($outline as $group)
                        @if ($group['title'])<p class="border-b border-line bg-paper px-4 py-2 text-sm font-semibold">{{ $group['title'] }}</p>@endif
                        @foreach ($group['items'] as $s)
                            @php($l = $s['lesson'])
                            @php($current = $lesson && $l->id === $lesson->id)
                            @if ($s['unlock_at'])
                                <div class="flex items-center gap-3 border-b border-line px-4 py-3 text-sm text-muted">
                                    <span class="grid size-5 shrink-0 place-items-center rounded-full border border-line-strong">{!! $lock !!}</span>
                                    <span class="min-w-0 flex-1"><span class="block truncate">{{ $l->title }}</span><span class="text-xs">{{ __(':d tarihinde açılır', ['d' => $s['unlock_at']->format('d.m.Y')]) }}</span></span>
                                </div>
                            @else
                                <a href="{{ $watchUrl($l) }}" @if ($current) aria-current="page" @endif @class(['flex items-center gap-3 border-b border-line px-4 py-3 text-sm hover:bg-brand-50', 'bg-brand-50 font-medium' => $current])>
                                    <span @class(['grid size-5 shrink-0 place-items-center rounded-full border', 'border-success bg-success text-white' => $s['done'], 'border-line-strong' => ! $s['done']])>@if ($s['done']){!! $check !!}<span class="sr-only">{{ __('Tamamlandı') }}</span>@endif</span>
                                    <span class="min-w-0 flex-1 truncate">{{ $l->title }}</span>
                                    @if ($l->durationLabel())<span class="shrink-0 text-xs text-muted">{{ $l->durationLabel() }}</span>@endif
                                </a>
                            @endif
                        @endforeach
                    @endforeach
                </nav>
            </aside>

            <div class="min-w-0">
                @if ($lesson)
                    @if ($lesson->isVideo())
                        <div class="aspect-video overflow-hidden rounded-lg bg-ink">
                            @if ($embed)
                                <iframe x-ref="player" x-on:load="attach()" src="{{ $embed }}" class="size-full" allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen title="{{ $lesson->title }}"></iframe>
                            @else
                                <div class="grid size-full place-items-center p-6 text-center text-sm text-white/80">{{ __('Video henüz tanımlanmadı.') }}</div>
                            @endif
                        </div>
                    @elseif ($lesson->type === \App\Enums\LessonType::Live)
                        <x-ui.card class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3"><x-layouts.icon name="calendar" class="size-5 text-brand" /><span>{{ $lesson->live_starts_at ? __('Canlı ders: :d', ['d' => $lesson->live_starts_at->format('d.m.Y H:i')]) : __('Canlı ders zamanı duyurulacak.') }}</span></div>
                            @if ($lesson->live_url)<x-ui.button :href="$lesson->live_url" target="_blank" rel="noopener">{{ __('Derse katıl') }}</x-ui.button>@endif
                        </x-ui.card>
                    @endif

                    <h2 class="mt-4 text-xl">{{ $lesson->title }}</h2>
                    <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted">
                        <x-ui.badge>{{ $lesson->type?->label() }}</x-ui.badge>
                        @if ($lesson->durationLabel())<span>{{ $lesson->durationLabel() }}</span>@endif
                        <span x-show="done" @if (! $isDone) x-cloak @endif><x-ui.badge tone="success">{{ __('Tamamlandı') }}</x-ui.badge></span>
                    </p>
                    @if ($lesson->content)
                        @if ($lesson->type === \App\Enums\LessonType::Assignment)<p class="mt-4 text-sm font-semibold">{{ __('Ödev yönergesi') }}</p>@endif
                        <div class="prose-morfik mt-3">{!! $lesson->content !!}</div>
                    @endif

                    @if ($lesson->attachments->isNotEmpty())
                        <ul class="mt-4 space-y-1.5 text-sm" aria-label="{{ __('Ek dosyalar') }}">
                            @foreach ($lesson->attachments as $file)
                                <li><a href="{{ route('panel.lesson.attachment', [$lesson->id, $file]) }}" class="inline-flex max-w-full items-center gap-2 text-brand underline"><x-layouts.icon name="download" class="size-4 shrink-0" /><span class="truncate">{{ $file->title }}</span></a></li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="mt-5 flex flex-wrap items-center gap-2">
                        @if ($prev)<x-ui.button :href="$watchUrl($prev)" variant="secondary" aria-keyshortcuts="p">← {{ __('Önceki') }}</x-ui.button>@endif
                        <form method="POST" x-ref="toggle" action="{{ route($isDone ? 'panel.lesson.uncomplete' : 'panel.lesson.complete', $lesson->id) }}">
                            @csrf @if ($isDone) @method('DELETE') @endif
                            @if ($isDone)
                                <x-ui.button type="submit" variant="secondary" aria-keyshortcuts="m">{{ __('Tamamlandı ✓') }} · {{ __('Geri al') }}</x-ui.button>
                            @else
                                <x-ui.button type="submit" aria-keyshortcuts="m">{{ __('Dersi tamamla') }}</x-ui.button>
                            @endif
                        </form>
                        @if ($next)<x-ui.button :href="$watchUrl($next)" variant="secondary" aria-keyshortcuts="n">{{ __('Sonraki ders') }} →</x-ui.button>@endif
                    </div>
                    <p class="mt-2 hidden text-xs text-muted sm:block">{{ __('Kısayollar:') }} <kbd class="rounded border border-line px-1">N</kbd> {{ __('sonraki') }} · <kbd class="rounded border border-line px-1">P</kbd> {{ __('önceki') }} · <kbd class="rounded border border-line px-1">M</kbd> {{ __('tamamla') }}</p>

                    {{-- Notlarım --}}
                    <section id="notlar" class="mt-8" aria-labelledby="notlar-baslik">
                        <h2 id="notlar-baslik" class="text-lg">{{ __('Notlarım') }}</h2>
                        <form method="POST" action="{{ route('panel.notes.store', $lesson->id) }}" class="mt-3 space-y-2">
                            @csrf
                            <x-ui.textarea name="body" rows="2" aria-label="{{ __('Not') }}" required />
                            <input type="hidden" name="position_seconds" :value="stamp && time > 0 ? Math.floor(time) : ''">
                            <div class="flex flex-wrap items-center gap-3">
                                <x-ui.button type="submit" size="sm">{{ __('Not ekle') }}</x-ui.button>
                                @if ($lesson->isVideo())<label class="flex items-center gap-2 text-sm text-muted" x-show="time > 0" x-cloak><input type="checkbox" x-model="stamp" class="size-4 rounded border-line-strong text-brand"> <span x-text="fmt(time)"></span> {{ __('anına bağla') }}</label>@endif
                            </div>
                        </form>
                        @if ($notes->isNotEmpty())
                            <ul class="mt-4 divide-y divide-line rounded-lg border border-line bg-surface">
                                @foreach ($notes as $note)
                                    <li class="px-4 py-3 text-sm" x-data="{ edit: false }">
                                        <div class="flex items-start gap-3" x-show="!edit">
                                            @if ($note->timeLabel())
                                                <a href="{{ $watchUrl($lesson, ['t' => $note->position_seconds]) }}" x-on:click.prevent="seek({{ (int) $note->position_seconds }})" class="shrink-0 rounded bg-brand-50 px-1.5 py-0.5 font-mono text-xs text-brand">{{ $note->timeLabel() }}</a>
                                            @endif
                                            <p class="min-w-0 flex-1 whitespace-pre-line break-words">{{ $note->body }}</p>
                                            <button type="button" class="shrink-0 text-xs text-muted hover:text-ink" x-on:click="edit = true">{{ __('Düzenle') }}</button>
                                            <form method="POST" action="{{ route('panel.notes.destroy', $note) }}" onsubmit="return confirm('{{ __('Not silinsin mi?') }}')">@csrf @method('DELETE')<button class="text-xs text-danger">{{ __('Sil') }}</button></form>
                                        </div>
                                        <form method="POST" action="{{ route('panel.notes.update', $note) }}" class="space-y-2" x-show="edit" x-cloak>
                                            @csrf @method('PUT')
                                            <textarea name="body" rows="2" required aria-label="{{ __('Not') }}" class="block w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm focus:border-brand focus:outline-none">{{ $note->body }}</textarea>
                                            <input type="hidden" name="position_seconds" value="{{ $note->position_seconds }}">
                                            <div class="flex gap-3"><x-ui.button type="submit" size="sm">{{ __('Kaydet') }}</x-ui.button><button type="button" class="text-sm text-muted" x-on:click="edit = false">{{ __('Vazgeç') }}</button></div>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @else
                    <x-ui.empty :title="__('Bu eğitimde henüz açık ders yok')" />
                @endif

                {{-- Sınavlar: sınav modülü kendi bölümünü sağlar; yoksa basit form --}}
                @if (view()->exists('panel.quizzes._course-quizzes'))
                    @include('panel.quizzes._course-quizzes', ['course' => $course, 'lesson' => null])
                @else
                    @foreach ($course->quizzes as $quiz)
                        <x-ui.card class="mt-8">
                            <h2 class="text-xl">{{ $quiz->title }}</h2>
                            <p class="mt-1 text-sm text-muted">{{ __('Geçme notu: %:n', ['n' => $quiz->pass_score]) }}@if (($attempts[$quiz->id] ?? collect())->isNotEmpty()) · {{ __('Son sonuç: %:s', ['s' => $attempts[$quiz->id]->first()->score]) }} @if ($attempts[$quiz->id]->contains('passed', true))<x-ui.badge tone="success">{{ __('Geçildi') }}</x-ui.badge>@endif @endif</p>
                            <form method="POST" action="{{ url('/panel/sinavlar/'.$quiz->id) }}" class="mt-4 space-y-5">
                                @csrf
                                @foreach ($quiz->questions as $q)
                                    <fieldset><legend class="font-medium">{{ $loop->iteration }}. {{ $q->body }}</legend>
                                        @foreach ($q->options as $option)<label class="mt-2 flex items-center gap-3 text-[0.95rem]"><input type="radio" name="answers[{{ $q->id }}]" value="{{ $option->id }}" class="size-4"> {{ $option->body }}</label>@endforeach
                                    </fieldset>
                                @endforeach
                                <x-ui.button type="submit">{{ __('Sınavı gönder') }}</x-ui.button>
                            </form>
                        </x-ui.card>
                    @endforeach
                @endif

                {{-- Soru & cevap (bu ders) --}}
                @if ($lesson)
                    <section id="sorular" class="mt-8" aria-labelledby="sorular-baslik">
                        <h2 id="sorular-baslik" class="text-lg">{{ __('Soru & cevap') }}</h2>
                        @if ($questions->isNotEmpty())
                            <ul class="mt-3 space-y-3">
                                @foreach ($questions as $question)
                                    <li class="rounded-lg border border-line bg-surface p-4 text-sm">
                                        <p class="flex flex-wrap items-center gap-2 text-xs text-muted"><span class="font-medium text-ink">{{ $question->user?->name }}</span><span>{{ $question->created_at->format('d.m.Y') }}</span>@if ($question->status !== \App\Enums\ReviewStatus::Approved)<x-ui.badge tone="warning">{{ $question->status->label() }}</x-ui.badge>@endif</p>
                                        <p class="mt-1.5 whitespace-pre-line break-words">{{ $question->body }}</p>
                                        @foreach ($question->answers as $answer)
                                            <div class="mt-3 border-l-2 border-brand pl-3">
                                                <p class="text-xs text-muted"><span class="font-medium text-brand">{{ $answer->user?->name }}</span> · {{ $answer->created_at->format('d.m.Y') }}</p>
                                                <p class="mt-1 whitespace-pre-line break-words">{{ $answer->body }}</p>
                                            </div>
                                        @endforeach
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        <form method="POST" action="{{ url('/panel/egitimlerim/'.$course->id.'/soru') }}" class="mt-3 space-y-2">@csrf
                            <input type="hidden" name="lesson_id" value="{{ $lesson->id }}">
                            <x-ui.textarea name="body" :label="__('Eğitmene soru sorun')" rows="2" /><x-ui.button type="submit" size="sm">{{ __('Gönder') }}</x-ui.button>
                        </form>
                    </section>
                @endif

                <x-ui.card class="mt-8"><h2 class="text-lg">{{ __('Bu eğitimi puanlayın') }}</h2>
                    <form method="POST" action="{{ url('/panel/egitimlerim/'.$course->id.'/yorum') }}" class="mt-3 grid gap-3 sm:grid-cols-[10rem_minmax(0,1fr)]">@csrf
                        <x-ui.select name="rating" :label="__('Puan')" :options="[5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★']" />
                        <x-ui.textarea name="body" :label="__('Yorumunuz')" rows="2" />
                        <div class="sm:col-span-2"><x-ui.button type="submit" size="sm">{{ __('Gönder') }}</x-ui.button></div>
                    </form>
                </x-ui.card>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
    document.addEventListener('alpine:init', () => {
        // Oynatıcı: konum bildirimi (YouTube/Vimeo/Bunny postMessage), %90 otomatik tamamlama, notta video anı, N/P/M kısayolları.
        window.Alpine.data('morfikPlayer', (cfg) => ({
            time: cfg.start || 0, dur: 0, saved: cfg.start || 0, done: cfg.done, autoDone: false, stamp: true,
            percent: cfg.percent, doneCount: cfg.doneCount, timer: null,
            init() {
                if (!cfg.hasEmbed || !cfg.positionUrl) return;
                window.addEventListener('message', (e) => this.receive(e));
                this.timer = setInterval(() => this.save(), 15000);
                const flush = () => this.beacon();
                window.addEventListener('pagehide', flush);
                document.addEventListener('visibilitychange', () => document.visibilityState === 'hidden' && flush());
            },
            post(msg) { this.$refs.player?.contentWindow?.postMessage(JSON.stringify(msg), '*'); },
            attach() {
                if (cfg.provider === 'youtube') this.post({ event: 'listening', id: 1, channel: 'widget' });
                if (cfg.provider === 'vimeo') { this.post({ method: 'addEventListener', value: 'timeupdate' }); this.post({ method: 'addEventListener', value: 'ended' }); }
                if (cfg.provider === 'bunny') { this.post({ context: 'player.js', version: '0.0.11', method: 'addEventListener', value: 'timeupdate' }); this.post({ context: 'player.js', version: '0.0.11', method: 'addEventListener', value: 'ended' }); }
            },
            receive(e) {
                if (!this.$refs.player || e.source !== this.$refs.player.contentWindow) return;
                let d = e.data; try { if (typeof d === 'string') d = JSON.parse(d); } catch (x) { return; }
                if (!d) return;
                if (d.event === 'infoDelivery' && d.info) { if (d.info.currentTime != null) this.time = d.info.currentTime; if (d.info.duration) this.dur = d.info.duration; if (d.info.playerState === 0) this.save(true); }
                if (d.event === 'timeupdate' && d.data) { this.time = d.data.seconds; this.dur = d.data.duration || this.dur; }
                if (d.context === 'player.js' && d.event === 'ready') this.attach();
                if (d.context === 'player.js' && d.event === 'timeupdate' && d.value) { this.time = d.value.seconds; this.dur = d.value.duration || this.dur; }
                if (d.event === 'ended') { this.time = this.dur || this.time; this.save(true); }
            },
            payload() { return { seconds: Math.floor(this.time), duration: Math.floor(this.dur) || null }; },
            async save(force = false) {
                if (!force && Math.abs(this.time - this.saved) < 5) return;
                this.saved = this.time;
                const r = await fetch(cfg.positionUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.token }, body: JSON.stringify(this.payload()) }).catch(() => null);
                if (!r || !r.ok) return;
                const d = await r.json();
                this.percent = d.percent; this.doneCount = d.done;
                if (d.completed) { this.done = true; this.autoDone = true; }
            },
            beacon() {
                if (Math.abs(this.time - this.saved) < 1 || !navigator.sendBeacon) return;
                this.saved = this.time;
                const f = new FormData(); const p = this.payload();
                f.append('_token', cfg.token); f.append('seconds', p.seconds); if (p.duration) f.append('duration', p.duration);
                navigator.sendBeacon(cfg.positionUrl, f);
            },
            seek(t) {
                if (!this.$refs.player) { window.location = cfg.reloadUrl + '&t=' + t; return; }
                if (cfg.provider === 'youtube') this.post({ event: 'command', func: 'seekTo', args: [t, true] });
                else if (cfg.provider === 'vimeo') this.post({ method: 'setCurrentTime', value: t });
                else if (cfg.provider === 'bunny') this.post({ context: 'player.js', version: '0.0.11', method: 'setCurrentTime', value: t });
                else { window.location = cfg.reloadUrl + '&t=' + t; return; }
                this.time = t; this.$refs.player.scrollIntoView({ behavior: 'smooth', block: 'center' });
            },
            fmt(s) { s = Math.floor(s); const h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), x = String(s % 60).padStart(2, '0'); return h ? `${h}:${String(m).padStart(2, '0')}:${x}` : `${m}:${x}`; },
            key(e) {
                if (e.ctrlKey || e.metaKey || e.altKey || e.defaultPrevented) return;
                const t = e.target; if (t.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(t.tagName)) return;
                const k = e.key.toLowerCase();
                if (k === 'n' && cfg.nextUrl) { this.beacon(); window.location = cfg.nextUrl; }
                else if (k === 'p' && cfg.prevUrl) { this.beacon(); window.location = cfg.prevUrl; }
                else if (k === 'm' && this.$refs.toggle) { this.$refs.toggle.requestSubmit(); }
            },
        }));
    });
    </script>
    @endpush
</x-layouts.panel>
