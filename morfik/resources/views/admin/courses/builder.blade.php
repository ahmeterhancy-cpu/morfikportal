@php
    use App\Enums\CourseStatus;
    use App\Support\Money;

    $exists = $course->exists;
    $published = $exists && $course->status === CourseStatus::Published;
    $group = $course->type?->group() ?? 'online';
    $listUrl = route($group === 'in_person' ? 'admin.events.index' : 'admin.courses.index');
    $action = $exists ? route('admin.builder.update', [$course, $step]) : route('admin.builder.store');
    $stepKeys = array_keys($steps);
    $stepIndex = array_search($step, $stepKeys, true);
    $isFirst = $stepIndex === 0;
    $isLast = $stepIndex === count($stepKeys) - 1;
    $field = 'block w-full h-11 rounded-md border border-line-strong bg-surface px-3.5 text-base placeholder:text-muted/70 focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none';
    $hasSales = $exists && \App\Services\Courses\CourseSteps::hasSales($course);
    $statusTone = ['published' => 'success', 'draft' => 'warning', 'archived' => 'neutral'];
    $kindLabels = ['online' => __('Online'), 'in_person' => __('Yüz yüze'), 'hybrid' => __('Hibrit'), 'workshop' => __('Atölye'), 'camp' => __('Kamp')];
    $cfg = [
        'kind' => old('kind', $course->kind()),
        'title' => old('title', $course->title ?? ''),
        'slug' => old('slug', $course->slug ?? ''),
        'originalSlug' => $course->slug,
        'slugTouched' => $exists,
        'published' => $published,
        'courseId' => $course->id,
        'slugUrl' => route('admin.builder.slug'),
        'host' => preg_replace('#^https?://#', '', rtrim(url('/'), '/')),
        'pricing' => old('pricing', $exists && ! $course->is_free ? 'paid' : ($exists ? 'free' : 'paid')),
        'price' => old('price', $exists && $course->price ? Money::format($course->price, false) : ''),
        'compare' => old('compare_price', $course->compare_price ? Money::format($course->compare_price, false) : ''),
        'access' => (string) old('access_months', $course->access_months ?? ''),
        'status' => old('status', $course->status?->value ?? 'draft'),
        'summary' => old('summary', $course->summary ?? ''),
        'seoTitle' => old('seo_title', $course->seo_title ?? ''),
        'seoDesc' => old('seo_description', $course->seo_description ?? ''),
        'certOn' => (bool) old('certificate_enabled', $course->certificate_enabled),
        'templateId' => (string) old('certificate_template_id', $course->certificate_template_id ?? ''),
        'defaultTemplateId' => $defaultTemplateId,
        'previewUrl' => feature('certificates') ? route('admin.certificate-templates.preview', ['template' => '__ID__']) : null,
        'cover' => upload_url($course->cover_path),
        'savedAt' => session('saved_at') ?? ($exists ? $course->updated_at?->format('H:i') : null),
        'autosave' => $exists && ! $published && $step !== 'mufredat',
        'subForms' => $step === 'mufredat',
        'checklist' => $checklist,
        'labels' => $kindLabels,
        'statusLabels' => CourseStatus::options(),
        'accessLabels' => ['' => __('Ömür boyu')] + collect(\App\Models\Course::ACCESS_MONTHS)->mapWithKeys(fn ($m) => [(string) $m => __(':n ay', ['n' => $m])])->all(),
        'text' => ['free' => __('Ücretsiz'), 'noPrice' => __('Fiyat girilmedi'), 'saveFailed' => __('Otomatik kayıt yapılamadı'), 'slugTaken' => __('Bu adres kullanılıyor; öneri:')],
    ];
@endphp
<x-layouts.admin :title="__('Kurs Oluşturucu')">
    <div x-data="courseBuilder(@js($cfg))" class="space-y-5">
        {{-- Enter tuşu formu "Kaydet" ile gönderir (sekme düğmeleriyle değil) --}}
        <button type="submit" form="builder-form" name="intent" value="save" class="sr-only" tabindex="-1" aria-hidden="true">{{ __('Kaydet') }}</button>

        {{-- Başlık: konum + eylemler --}}
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="min-w-0">
                <nav aria-label="{{ __('Konum') }}" class="flex min-w-0 items-center gap-1.5 text-sm text-muted">
                    <a href="{{ $listUrl }}" class="shrink-0 text-brand hover:underline">{{ $group === 'in_person' ? __('Etkinlikler') : __('Kurslar') }}</a>
                    <span aria-hidden="true">/</span>
                    <span class="truncate text-ink" x-text="title || @js($exists ? $course->title : __('Yeni kurs'))">{{ $exists ? $course->title : __('Yeni kurs') }}</span>
                </nav>
                <p class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                    @if ($exists)<x-ui.badge :tone="$statusTone[$course->status->value] ?? 'neutral'">{{ $course->status->label() }}</x-ui.badge>@endif
                    @if ($course->isScheduled())<x-ui.badge tone="brand">{{ __('Planlı: :d', ['d' => $course->published_at->format('d.m.Y H:i')]) }}</x-ui.badge>@endif
                    <span class="text-xs text-muted" aria-live="polite">
                        <span x-show="saving" x-cloak>{{ __('Kaydediliyor…') }}</span>
                        <span x-show="!saving && error" x-cloak class="text-danger" x-text="error"></span>
                        <span x-show="!saving && !error && dirty" x-cloak>{{ __('Kaydedilmemiş değişiklik') }}</span>
                        <span x-show="!saving && !error && !dirty && savedAt" x-cloak class="inline-flex items-center gap-1 text-success"><x-layouts.icon name="check" class="size-3.5" /><span x-text="@js(__('Kaydedildi')) + ' ' + savedAt"></span></span>
                    </span>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($exists)
                    <x-ui.button :href="$course->publicUrl()" target="_blank" rel="noopener" variant="secondary" size="sm"><x-layouts.icon name="eye" class="size-4" />{{ __('Önizle') }}</x-ui.button>
                @endif
                @if ($published)
                    <x-ui.button type="submit" form="builder-form" name="intent" value="unpublish" variant="secondary" size="sm">{{ __('Taslağa al') }}</x-ui.button>
                    <x-ui.button type="submit" form="builder-form" name="intent" value="save" size="sm">{{ __('Kaydet') }}</x-ui.button>
                @else
                    <x-ui.button type="submit" form="builder-form" name="intent" value="save" variant="secondary" size="sm">{{ __('Taslak Kaydet') }}</x-ui.button>
                    <x-ui.button type="submit" form="builder-form" name="intent" value="publish" size="sm">{{ __('Yayınla') }}</x-ui.button>
                @endif
            </div>
        </div>

        @if (session('status'))<x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>@endif
        @if (session('publish_error'))
            <x-ui.alert tone="danger"><p class="font-medium">{{ session('publish_error') }}</p>
                @if ($errors->any())<ul class="mt-1 list-disc space-y-0.5 pl-5">@foreach (array_unique($errors->all()) as $message)<li>{{ $message }}</li>@endforeach</ul>@endif
            </x-ui.alert>
        @elseif ($errors->any())<x-ui.alert tone="danger">{{ $step === 'mufredat' ? $errors->first() : __('Bazı alanlar hatalı; işaretli alanları kontrol edin.') }}</x-ui.alert>@endif

        {{-- Adımlar: her geçiş bu adımı kaydeder --}}
        <nav aria-label="{{ __('Adımlar') }}" class="-mx-4 overflow-x-auto px-4 lg:mx-0 lg:px-0">
            <ol class="flex min-w-max gap-1 rounded-lg border border-line bg-surface p-1">
                @foreach ($steps as $key => $label)
                    @php($on = $key === $step)
                    <li>
                        <button type="submit" form="builder-form" name="goto" value="{{ $key }}" @disabled(! $exists && ! $on) @if ($on) aria-current="step" @endif
                            @class(['flex h-10 items-center gap-2 whitespace-nowrap rounded-md px-3 text-sm transition-colors disabled:cursor-not-allowed disabled:opacity-50 lg:px-4',
                                'bg-brand text-white font-medium' => $on, 'text-ink/80 hover:bg-paper' => ! $on])>
                            <span @class(['grid size-5 place-items-center rounded-full text-xs tabular-nums', 'bg-white/20' => $on, 'bg-paper text-muted' => ! $on])>{{ $loop->iteration }}</span>
                            <span class="lg:hidden">{{ \App\Services\Courses\CourseSteps::short($key) }}</span><span class="hidden lg:inline">{{ $label }}</span>
                        </button>
                    </li>
                @endforeach
            </ol>
        </nav>

        @if ($step === 'mufredat')
            {{-- Bu adımda alan yok: düzenleyiciler kendi formlarıyla anında kaydeder --}}
            <form id="builder-form" method="POST" action="{{ $action }}">@csrf @method('PUT')</form>
        @endif

        @if ($step !== 'mufredat')
        <form id="builder-form" method="POST" action="{{ $action }}" enctype="multipart/form-data" class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_19rem] lg:items-start lg:gap-6" x-ref="form">
            @csrf @if ($exists) @method('PUT') @endif
        @else
        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_19rem] lg:items-start lg:gap-6">
        @endif
            <div class="min-w-0 space-y-5">
                @includeWhen($step === 'temel', 'admin.courses.builder._basics')
                @includeWhen($step === 'mufredat', 'admin.courses.builder._content')
                @includeWhen($step === 'fiyat', 'admin.courses.builder._pricing')
                @includeWhen($step === 'sertifika', 'admin.courses.builder._certificate')
                @includeWhen($step === 'yayin', 'admin.courses.builder._publish')

                <div class="flex items-center justify-between gap-3 border-t border-line pt-4">
                    <x-ui.button type="submit" form="builder-form" name="intent" value="prev" variant="secondary" :disabled="$isFirst">← {{ __('Önceki') }}</x-ui.button>
                    @if (! $isLast)
                        <x-ui.button type="submit" form="builder-form" name="intent" value="next">{{ __('Sonraki adım') }} →</x-ui.button>
                    @elseif ($published)
                        <x-ui.button type="submit" form="builder-form" name="intent" value="save">{{ __('Kaydet') }}</x-ui.button>
                    @else
                        <x-ui.button type="submit" form="builder-form" name="intent" value="publish">{{ __('Yayınla') }}</x-ui.button>
                    @endif
                </div>
            </div>

            <aside class="min-w-0 space-y-5 lg:sticky lg:top-20">
                @includeWhen($step === 'temel', 'admin.courses.builder._media')
                @include('admin.courses.builder._summary')
            </aside>
        @if ($step !== 'mufredat')
        </form>
        @else
        </div>
        @endif
    </div>

    @push('scripts')
    <script>
    document.addEventListener('alpine:init', () => {
        // Kurs Oluşturucu: canlı özet, başlıktan adres, taslakta otomatik kayıt, kaydedilmemiş değişiklik uyarısı.
        window.Alpine.data('courseBuilder', (cfg) => ({
            ...cfg, slugHint: '', dirty: false, saving: false, error: '', submitting: false, timer: null, slugTimer: null,
            init() {
                // Dar ekranda etkin adım sekmesi görünür alana kaydırılır
                const tab = this.$root.querySelector('[aria-current="step"]');
                const strip = tab && tab.closest('nav');
                if (strip && strip.scrollWidth > strip.clientWidth) strip.scrollLeft = tab.offsetLeft - (strip.clientWidth - tab.offsetWidth) / 2;
                const form = document.getElementById('builder-form');
                if (!form) return;
                const mark = (e) => { if (e.target.closest('[data-no-dirty]')) return; this.dirty = true; this.error = ''; this.queue(e); };
                form.addEventListener('input', mark);
                form.addEventListener('change', mark);
                if (this.subForms) {
                    // 2. adım: oturum/ders formları kendi düğmeleriyle kaydeder. Doldurulmuş ama gönderilmemiş
                    // bir form varken üstteki Kaydet/Sonraki adım vb. önce o formu kaydeder (girilen bilgi kaybolmasın).
                    const own = (f) => f && f !== form && !/^delete$/i.test(f.querySelector('input[name="_method"]')?.value || '');
                    const touch = (e) => { const f = e.target.form || e.target.closest('form'); if (own(f) && !e.target.closest('[data-no-dirty]')) { f.dataset.pending = '1'; this.dirty = true; } };
                    document.addEventListener('input', touch);
                    document.addEventListener('change', touch);
                    form.addEventListener('submit', (e) => {
                        const pending = document.querySelector('form[data-pending]');
                        if (!pending) return;
                        e.preventDefault(); e.stopImmediatePropagation();
                        pending.closest('details')?.setAttribute('open', '');
                        pending.requestSubmit();
                    });
                }
                // form="builder-form" düğmeleri (sekmeler, üst eylemler) de bu olayı tetikler
                form.addEventListener('submit', () => { this.submitting = true; clearTimeout(this.timer); });
                // Müfredat/oturum formları sayfayı yeniler; adımda kaydedilmemiş alan yoktur
                document.addEventListener('submit', (e) => { if (e.target !== form) this.submitting = true; });
                window.addEventListener('beforeunload', (e) => { if (this.dirty && !this.submitting) { e.preventDefault(); e.returnValue = ''; } });
            },
            queue(e) {
                if (!this.autosave || (e.target && e.target.type === 'file')) return;
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.save(), 4000);
            },
            async save() {
                const form = document.getElementById('builder-form');
                if (!form || this.saving || this.submitting) return;
                const data = new FormData(form);
                data.delete('cover'); data.set('intent', 'autosave');
                this.saving = true;
                try {
                    const r = await fetch(form.action, { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: data });
                    const d = await r.json().catch(() => ({}));
                    if (r.ok) { this.dirty = false; this.savedAt = d.saved_at; this.checklist = d.checklist || this.checklist; if (d.slug) { this.slug = d.slug; this.originalSlug = this.originalSlug || d.slug; } }
                    else { this.error = d.errors ? Object.values(d.errors)[0][0] : this.text.saveFailed; }
                } catch (err) { this.error = this.text.saveFailed; }
                this.saving = false;
            },
            // Başlıktan benzersiz adres (elle değiştirilmediyse)
            titleChanged() {
                if (this.slugTouched) return;
                clearTimeout(this.slugTimer);
                this.slugTimer = setTimeout(async () => {
                    const r = await fetch(this.slugUrl + '?baslik=' + encodeURIComponent(this.title) + (this.courseId ? '&kurs=' + this.courseId : ''), { headers: { 'Accept': 'application/json' } }).catch(() => null);
                    if (r && r.ok) { const d = await r.json(); this.slug = d.slug; this.slugHint = ''; }
                }, 400);
            },
            slugChanged() {
                this.slugTouched = true;
                clearTimeout(this.slugTimer);
                if (!this.slug) { this.slugHint = ''; return; }
                this.slugTimer = setTimeout(async () => {
                    const r = await fetch(this.slugUrl + '?adres=' + encodeURIComponent(this.slug) + (this.courseId ? '&kurs=' + this.courseId : ''), { headers: { 'Accept': 'application/json' } }).catch(() => null);
                    if (r && r.ok) { const d = await r.json(); this.slugHint = d.taken ? this.text.slugTaken + ' ' + d.suggestion : ''; }
                }, 400);
            },
            wrap(open, close) {
                const t = this.$refs.desc; if (!t) return;
                const s = t.selectionStart, e = t.selectionEnd, v = t.value;
                t.value = v.slice(0, s) + open + v.slice(s, e) + close + v.slice(e);
                t.dispatchEvent(new Event('input', { bubbles: true })); t.focus(); t.setSelectionRange(s + open.length, e + open.length);
            },
            pickCover(e) { const f = e.target.files[0]; if (f) { this.cover = URL.createObjectURL(f); this.$refs.removeCover && (this.$refs.removeCover.value = '0'); } },
            removeCover() { this.cover = null; if (this.$refs.coverInput) this.$refs.coverInput.value = ''; if (this.$refs.removeCover) this.$refs.removeCover.value = '1'; this.dirty = true; },
            get curriculum() { return ['online', 'hybrid'].includes(this.kind); },
            get sessions() { return this.kind !== 'online'; },
            get kindLabel() { return this.labels[this.kind] || ''; },
            get priceLabel() { return this.pricing === 'free' ? this.text.free : (this.price ? '₺' + this.price : this.text.noPrice); },
            get accessLabel() { return this.accessLabels[this.access] || this.accessLabels['']; },
            get statusLabel() { return this.statusLabels[this.status] || ''; },
            get publicPath() { return (this.curriculum ? '/egitimler/' : '/etkinlikler/') + (this.slug || '…'); },
            get templatePreview() {
                const id = this.templateId || this.defaultTemplateId;
                return this.previewUrl && id ? this.previewUrl.replace('__ID__', id) + (this.courseId ? '?kurs=' + this.courseId : '') : null;
            },
        }));
    });
    </script>
    @endpush
</x-layouts.admin>
