@php
    $allLessons = $course->sections->flatMap->lessons->concat($orphans);
    $totalSeconds = (int) $allLessons->sum('duration_seconds');
    $sectionOptions = $course->sections->pluck('title', 'id')->all();
    $grip = '<svg class="size-4" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><circle cx="5.5" cy="3.5" r="1.2"/><circle cx="10.5" cy="3.5" r="1.2"/><circle cx="5.5" cy="8" r="1.2"/><circle cx="10.5" cy="8" r="1.2"/><circle cx="5.5" cy="12.5" r="1.2"/><circle cx="10.5" cy="12.5" r="1.2"/></svg>';
@endphp
<x-layouts.admin :title="$course->title">
    @include('admin.partials.course-tabs', ['course' => $course, 'tab' => 'mufredat'])
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="max-w-4xl space-y-4" x-data="morfikCurriculum(@js(['url' => route('admin.curriculum.reorder', $course), 'token' => csrf_token()]))"
        x-on:dragstart="start($event)" x-on:dragover="over($event)" x-on:drop.prevent x-on:dragend="end()">
        <div class="flex flex-wrap items-center justify-between gap-2 text-sm text-muted">
            <p>{{ __(':s bölüm · :l ders', ['s' => $course->sections->count(), 'l' => $allLessons->count()]) }}@if ($totalSeconds) · {{ \App\Models\Lesson::formatDuration($totalSeconds) }}@endif</p>
            <p aria-live="polite" class="min-h-5"><span x-show="state === 'saving'" x-cloak>{{ __('Kaydediliyor…') }}</span><span x-show="state === 'saved'" x-cloak class="text-success">{{ __('Sıra kaydedildi') }}</span><span x-show="state === 'error'" x-cloak class="text-danger">{{ __('Sıra kaydedilemedi, sayfayı yenileyin.') }}</span></p>
        </div>

        <ul class="space-y-4" data-section-list>
            @foreach ($course->sections as $section)
                <li data-drag="section" data-id="{{ $section->id }}">
                    <x-ui.card class="space-y-3" padding="p-3 sm:p-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="hidden cursor-grab text-muted sm:inline" title="{{ __('Sürükleyerek sırala') }}" x-on:mousedown="grab($el)" x-on:mouseup="release($el)">{!! $grip !!}</span>
                            <form method="POST" action="{{ route('admin.curriculum.section.update', [$course, $section]) }}" class="flex min-w-0 flex-1 gap-2" x-on:submit.prevent="saveSection($el)">
                                @csrf @method('PUT')
                                <div class="min-w-0 flex-1"><x-ui.input name="title" :value="$section->title" aria-label="{{ __('Bölüm adı') }}" class="!h-10" /></div>
                                <x-ui.button type="submit" size="sm" variant="secondary" class="self-center">{{ __('Kaydet') }}</x-ui.button>
                            </form>
                            <div class="flex items-center gap-1">
                                <button type="button" class="grid size-9 place-items-center rounded-md border border-line hover:bg-paper" x-on:click="nudge($el, -1)" aria-label="{{ __('Bölümü yukarı taşı') }}">↑</button>
                                <button type="button" class="grid size-9 place-items-center rounded-md border border-line hover:bg-paper" x-on:click="nudge($el, 1)" aria-label="{{ __('Bölümü aşağı taşı') }}">↓</button>
                                <form method="POST" action="{{ route('admin.curriculum.section.destroy', [$course, $section]) }}" onsubmit="return confirm('{{ __('Bölüm ve dersleri silinsin mi?') }}')">@csrf @method('DELETE')<button class="px-2 text-sm text-danger">{{ __('Sil') }}</button></form>
                            </div>
                        </div>

                        <ul data-lesson-list data-section="{{ $section->id }}" class="space-y-2" :class="kind === 'lesson' && 'min-h-12 rounded-md border border-dashed border-line-strong p-1'">
                            @foreach ($section->lessons as $lesson)
                                @include('admin.courses._lesson-row', ['lesson' => $lesson])
                            @endforeach
                        </ul>

                        <details class="rounded-md border border-dashed border-line-strong">
                            <summary class="cursor-pointer px-3 py-2 text-sm font-medium text-brand">+ {{ __('Ders ekle') }}</summary>
                            <div class="border-t border-line p-3">@include('admin.courses._lesson-form', ['action' => route('admin.curriculum.lesson.store', [$course, $section]), 'method' => 'POST', 'lesson' => null, 'sections' => []])</div>
                        </details>
                    </x-ui.card>
                </li>
            @endforeach
        </ul>

        @if ($orphans->isNotEmpty())
            <x-ui.card padding="p-3 sm:p-4" class="space-y-2">
                <p class="text-sm font-medium">{{ __('Bölümsüz dersler') }}</p>
                <ul class="space-y-2">@foreach ($orphans as $lesson)@include('admin.courses._lesson-row', ['lesson' => $lesson, 'static' => true])@endforeach</ul>
            </x-ui.card>
        @endif

        <x-ui.card padding="p-4"><form method="POST" action="{{ route('admin.curriculum.section.store', $course) }}" class="flex gap-2">@csrf<div class="flex-1"><x-ui.input name="title" :placeholder="__('Yeni bölüm adı')" aria-label="{{ __('Yeni bölüm adı') }}" required /></div><x-ui.button type="submit" class="self-center">{{ __('Bölüm ekle') }}</x-ui.button></form></x-ui.card>
    </div>

    @push('scripts')
    <script>
    document.addEventListener('alpine:init', () => {
        // Müfredat sürükle-bırak: bölümler kendi listesinde, dersler bölümler arasında taşınır; her bırakışta tam sıra kaydedilir.
        window.Alpine.data('morfikCurriculum', (cfg) => ({
            drag: null, kind: null, state: '', timer: null,
            grab(handle) { const el = handle.closest('[data-drag]'); el.draggable = true; },
            release(handle) { const el = handle.closest('[data-drag]'); if (el !== this.drag) el.draggable = false; },
            start(e) {
                const el = e.target.closest?.('[data-drag]');
                if (!el || !el.draggable) return;
                this.drag = el; this.kind = el.dataset.drag;
                e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', el.dataset.id);
                el.classList.add('opacity-50');
            },
            over(e) {
                if (!this.drag) return;
                const list = e.target.closest(this.kind === 'section' ? '[data-section-list]' : '[data-lesson-list]');
                if (!list) return;
                e.preventDefault();
                const items = [...list.children].filter((x) => x.dataset.drag === this.kind && x !== this.drag);
                const next = items.find((x) => { const r = x.getBoundingClientRect(); return e.clientY < r.top + r.height / 2; });
                if (next ? next.previousElementSibling !== this.drag : list.lastElementChild !== this.drag) list.insertBefore(this.drag, next || null);
            },
            end() {
                if (!this.drag) return;
                this.drag.classList.remove('opacity-50'); this.drag.draggable = false;
                this.drag = null; this.kind = null; this.save();
            },
            nudge(btn, dir) {
                const el = btn.closest('[data-drag]');
                const sib = dir < 0 ? el.previousElementSibling : el.nextElementSibling;
                if (!sib || sib.dataset.drag !== el.dataset.drag) return;
                dir < 0 ? el.parentNode.insertBefore(el, sib) : el.parentNode.insertBefore(sib, el);
                btn.focus(); this.save();
            },
            order() {
                return [...this.$root.querySelectorAll('[data-section-list] > [data-drag=section]')].map((s) => ({
                    id: +s.dataset.id,
                    lessons: [...s.querySelectorAll('[data-lesson-list] > [data-drag=lesson]')].map((l) => +l.dataset.id),
                }));
            },
            async save() {
                this.state = 'saving'; clearTimeout(this.timer);
                try {
                    const r = await fetch(cfg.url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.token }, body: JSON.stringify({ sections: this.order() }) });
                    this.state = r.ok ? 'saved' : 'error';
                } catch (e) { this.state = 'error'; }
                if (this.state === 'saved') this.timer = setTimeout(() => (this.state = ''), 2000);
            },
            async saveSection(form) {
                this.state = 'saving';
                const r = await fetch(form.action, { method: 'POST', headers: { 'Accept': 'application/json' }, body: new FormData(form) }).catch(() => null);
                this.state = r && r.ok ? 'saved' : 'error';
                if (r && r.ok) this.timer = setTimeout(() => (this.state = ''), 2000);
            },
        }));

        // Ders satırı hızlı düzenleme (ad, süre, önizleme) — sayfa yenilenmeden.
        window.Alpine.data('morfikLessonRow', (cfg) => ({
            open: false, edit: false, busy: false, error: '', ...cfg.values,
            async quick() {
                this.busy = true; this.error = '';
                const r = await fetch(cfg.url, { method: 'PATCH', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.token }, body: JSON.stringify({ title: this.title, duration: this.duration || '', is_preview: this.preview }) }).catch(() => null);
                this.busy = false;
                if (r && r.ok) { const d = await r.json(); this.title = d.title; this.duration = d.duration || ''; this.preview = d.is_preview; this.edit = false; return; }
                const d = r ? await r.json().catch(() => ({})) : {};
                this.error = d.errors ? Object.values(d.errors)[0][0] : cfg.failed;
            },
        }));
    });
    </script>
    @endpush
</x-layouts.admin>
