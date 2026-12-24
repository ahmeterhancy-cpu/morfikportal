{{-- 1 · Temel bilgiler --}}
@php
    $cards = [
        'online' => [__('Online'), __('Video ders, quiz, ödev'), 'book'],
        'in_person' => [__('Yüz Yüze'), __('Tarihli oturum, kontenjan'), 'calendar'],
        'hybrid' => [__('Hibrit'), __('Online içerik + oturum'), 'layers'],
        'workshop' => [__('Atölye / Kamp'), __('Tek etkinlik, konaklama'), 'leaf'],
    ];
    $listRows = fn ($name) => collect(old($name, $course->{$name} ?? []))->values()->map(fn ($v, $i) => ['id' => $i + 1, 'v' => (string) $v])->all();
    $faqRows = collect(old('faq', $course->faq ?? []))->values()->map(fn ($r, $i) => ['id' => $i + 1, 'q' => (string) ($r['q'] ?? ''), 'a' => (string) ($r['a'] ?? '')])->all();
    $card = 'rounded-lg border border-line bg-surface p-4 shadow-card sm:p-6';
@endphp

<section class="{{ $card }}" aria-labelledby="kb-type">
    <h2 id="kb-type" class="text-base font-semibold">{{ __('Kurs tipi') }}</h2>
    <input type="hidden" name="kind" :value="kind" value="{{ $cfg['kind'] }}">
    <div class="mt-3 grid grid-cols-2 gap-2 lg:grid-cols-3 2xl:grid-cols-5" role="radiogroup" aria-labelledby="kb-type">
        @foreach ($cards as $value => [$label, $desc, $icon])
            @php($locked = $hasSales && \App\Services\Courses\CourseSteps::typeFor($value) !== $course->type)
            @php($active = $value === 'workshop' ? "['workshop','camp'].includes(kind)" : "kind === '{$value}'")
            <button type="button" role="radio" :aria-checked="({{ $active }}).toString()" @disabled($locked) @if ($locked) title="{{ __('Satışı olan eğitimin türü değiştirilemez.') }}" @endif
                x-on:click="kind = {{ $value === 'workshop' ? "(['workshop','camp'].includes(kind) ? kind : 'workshop')" : "'{$value}'" }}; dirty = true"
                class="flex min-h-[4.5rem] min-w-0 items-start gap-2.5 rounded-lg border-2 p-3 text-left transition-colors disabled:cursor-not-allowed disabled:opacity-50"
                :class="({{ $active }}) ? 'border-brand bg-brand-50' : 'border-line hover:border-line-strong'">
                <x-layouts.icon :name="$icon" class="mt-0.5 size-5 shrink-0 text-brand" />
                <span class="min-w-0"><strong class="block text-[0.95rem]">{{ $label }}</strong><span class="block text-xs leading-snug text-muted">{{ $desc }}</span></span>
            </button>
        @endforeach
        @if ($consulting && ! $exists)
            <a href="{{ route('admin.consulting.packages') }}#yeni-paket" class="flex min-h-[4.5rem] min-w-0 items-start gap-2.5 rounded-lg border-2 border-dashed border-line-strong p-3 text-left hover:border-brand">
                <x-layouts.icon name="phone" class="mt-0.5 size-5 shrink-0 text-brand" />
                <span class="min-w-0"><strong class="block text-[0.95rem]">{{ __('Danışmanlık') }}</strong><span class="block text-xs leading-snug text-muted">{{ __('Seans paketi, randevu') }}</span></span>
            </a>
        @endif
    </div>
    <div x-show="['workshop','camp'].includes(kind)" x-cloak class="mt-3 flex flex-wrap gap-2" role="radiogroup" aria-label="{{ __('Etkinlik biçimi') }}">
        @foreach (['workshop' => __('Atölye'), 'camp' => __('Kamp')] as $value => $label)
            <button type="button" role="radio" :aria-checked="(kind === '{{ $value }}').toString()" x-on:click="kind = '{{ $value }}'; dirty = true"
                class="h-10 rounded-md border px-4 text-sm font-medium" :class="kind === '{{ $value }}' ? 'border-brand bg-brand text-white' : 'border-line-strong bg-surface text-ink hover:border-ink'">{{ $label }}</button>
        @endforeach
    </div>
    @error('kind')<p class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror
</section>

<section class="{{ $card }} space-y-4" aria-label="{{ __('Temel bilgiler') }}">
    <x-ui.input name="title" :label="__('Kurs başlığı').' *'" :value="$cfg['title']" x-model="title" x-on:input="titleChanged()" required maxlength="200" :placeholder="__('Örn. Kuantum Düşünce Teknikleri')" />

    <div>
        <x-ui.label for="kb-slug">{{ __('Kalıcı bağlantı') }}</x-ui.label>
        <div @class(['flex min-w-0 items-center overflow-hidden rounded-md border bg-surface focus-within:border-brand focus-within:ring-2 focus-within:ring-brand/20', 'border-danger' => $errors->has('slug'), 'border-line-strong' => ! $errors->has('slug')])>
            <span class="hidden shrink-0 pl-3.5 text-sm text-muted sm:inline" x-text="host + (curriculum ? '/egitimler/' : '/etkinlikler/')"></span>
            <input id="kb-slug" name="slug" type="text" value="{{ $cfg['slug'] }}" x-model="slug" x-on:input="slugChanged()" maxlength="200" autocomplete="off" spellcheck="false"
                class="h-11 min-w-0 flex-1 border-0 bg-transparent px-3.5 text-base focus:outline-none focus:ring-0 sm:pl-0.5" placeholder="{{ __('başlıktan oluşur') }}">
        </div>
        <p x-show="slugHint" x-cloak class="mt-1.5 text-sm text-warning" x-text="slugHint"></p>
        <p x-show="published && originalSlug && slug !== originalSlug" x-cloak class="mt-1.5 text-sm text-warning">{{ __('Yayındaki kursun adresi değişirse eski bağlantı çalışmaz.') }}</p>
        @error('slug')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
    </div>

    <x-ui.textarea name="summary" :label="__('Kısa açıklama')" rows="2" maxlength="500" x-model="summary" :placeholder="__('Kartta ve aramada görünen 1–2 cümle')">{{ $cfg['summary'] }}</x-ui.textarea>

    <div>
        <x-ui.label for="kb-desc">{{ __('Açıklama') }}</x-ui.label>
        <div class="rounded-md border focus-within:border-brand focus-within:ring-2 focus-within:ring-brand/20 {{ $errors->has('description') ? 'border-danger' : 'border-line-strong' }}">
            <div class="flex flex-wrap gap-1 border-b border-line bg-paper/60 p-1.5" role="toolbar" aria-label="{{ __('Biçimlendirme') }}" data-no-dirty>
                @foreach ([[__('Kalın'), '<strong>', '</strong>'], [__('İtalik'), '<em>', '</em>'], [__('Başlık'), '<h3>', '</h3>'], [__('Paragraf'), '<p>', '</p>'], [__('Liste'), "<ul>\n  <li>", "</li>\n</ul>"], [__('Bağlantı'), '<a href="https://">', '</a>']] as [$label, $open, $close])
                    <button type="button" x-on:click="wrap(@js($open), @js($close))" class="h-8 rounded border border-line bg-surface px-2.5 text-xs font-semibold text-ink hover:border-brand hover:text-brand">{{ $label }}</button>
                @endforeach
            </div>
            <textarea id="kb-desc" name="description" x-ref="desc" rows="10" class="block w-full rounded-b-md border-0 bg-surface px-3.5 py-2.5 font-mono text-sm focus:outline-none focus:ring-0">{{ old('description', $course->description) }}</textarea>
        </div>
        @error('description')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        @if ($isAdmin)
            <x-ui.select name="instructor_id" :label="__('Eğitmen')" :value="$course->instructor_id" :options="$instructors" :placeholder="__('Seçin')" />
        @else
            <div><x-ui.label>{{ __('Eğitmen') }}</x-ui.label><p class="flex h-11 items-center rounded-md border border-line bg-paper px-3.5 text-sm">{{ $course->instructor?->name ?? auth()->user()->name }}</p></div>
        @endif
        <x-ui.select name="category_id" :label="__('Kategori')" :value="$course->category_id" :options="$categories" :placeholder="__('Seçin')" />
        <div x-show="curriculum"><x-ui.select name="level" :label="__('Zorluk')" :value="$course->level" :options="['baslangic' => __('Başlangıç'), 'orta' => __('Orta'), 'ileri' => __('İleri')]" :placeholder="__('Belirtilmemiş')" /></div>
        <div x-show="curriculum"><x-ui.select name="prerequisite_course_id" :label="__('Ön koşul kurs')" :value="$course->prerequisite_course_id" :options="$prerequisites" :placeholder="__('Yok')" /></div>
        <div x-show="curriculum"><x-ui.input name="duration_minutes" type="number" min="0" :label="__('Toplam süre (dk)')" :value="$course->duration_minutes" /></div>
        <div x-show="sessions" x-cloak><x-ui.input name="location" :label="__('Genel mekân')" :value="$course->location" :placeholder="__('Örn. Lefkoşa')" /></div>
        <div x-show="kind === 'in_person'" x-cloak class="sm:col-span-2"><input type="hidden" name="is_live_online" value="0"><x-ui.checkbox name="is_live_online" :checked="old('is_live_online', $course->is_live_online)">{{ __('Canlı online eğitim (Zoom vb.)') }}</x-ui.checkbox></div>
        <div x-show="['workshop','camp'].includes(kind)" x-cloak class="sm:col-span-2"><x-ui.textarea name="accommodation" :label="__('Konaklama')" rows="3" maxlength="3000" :placeholder="__('Otel, oda tipi, dahil olanlar')">{{ $course->accommodation }}</x-ui.textarea></div>
    </div>
</section>

@foreach (['outcomes' => [__('Kazanımlar'), __('Örn. Temel kavramları uygulamada kullanmak'), __('Kazanım ekle')], 'requirements' => [__('Gereksinimler'), __('Örn. Ön bilgi gerekmez'), __('Gereksinim ekle')]] as $name => [$label, $ph, $addLabel])
    <section class="{{ $card }}" x-data="{ rows: @js($listRows($name)), next: 1000, add() { if (this.rows.length < 20) { this.rows.push({ id: this.next++, v: '' }); this.$nextTick(() => this.$el.querySelector('[data-row]:last-of-type input')?.focus()) } } }">
        <h2 class="text-base font-semibold">{{ $label }} <span class="text-sm font-normal text-muted" x-text="`(${rows.length}/20)`"></span></h2>
        <div class="mt-3 space-y-2">
            <template x-for="(row, i) in rows" :key="row.id">
                <div class="flex gap-2" data-row>
                    <input type="text" :name="`{{ $name }}[${i}]`" x-model="row.v" maxlength="300" class="{{ $field }} min-w-0" placeholder="{{ $ph }}" aria-label="{{ $label }}">
                    <button type="button" class="grid size-11 shrink-0 place-items-center rounded-md border border-line-strong text-muted hover:border-danger hover:text-danger" x-on:click="rows.splice(i, 1); dirty = true" aria-label="{{ __('Satırı kaldır') }}"><x-layouts.icon name="x" class="size-4" /></button>
                </div>
            </template>
        </div>
        <button type="button" class="mt-3 text-sm font-medium text-brand hover:underline disabled:text-muted disabled:no-underline" x-on:click="add()" :disabled="rows.length >= 20">+ {{ $addLabel }}</button>
        @if ($errors->has($name) || $errors->has($name.'.*'))<p class="mt-1.5 text-sm text-danger">{{ $errors->first($name) ?: $errors->first($name.'.*') }}</p>@endif
    </section>
@endforeach

<section class="{{ $card }}" x-data="{ rows: @js($faqRows), next: 1000, add() { if (this.rows.length < 30) this.rows.push({ id: this.next++, q: '', a: '' }) } }">
    <h2 class="text-base font-semibold">{{ __('Sık sorulan sorular') }}</h2>
    <div class="mt-3 space-y-3">
        <template x-for="(row, i) in rows" :key="row.id">
            <div class="rounded-md border border-line p-3">
                <div class="flex gap-2">
                    <input type="text" :name="`faq[${i}][q]`" x-model="row.q" maxlength="300" class="{{ $field }} min-w-0" placeholder="{{ __('Soru') }}" aria-label="{{ __('Soru') }}">
                    <button type="button" class="grid size-11 shrink-0 place-items-center rounded-md border border-line-strong text-muted hover:border-danger hover:text-danger" x-on:click="rows.splice(i, 1); dirty = true" aria-label="{{ __('Soruyu kaldır') }}"><x-layouts.icon name="x" class="size-4" /></button>
                </div>
                <textarea :name="`faq[${i}][a]`" x-model="row.a" rows="2" maxlength="3000" class="mt-2 block w-full rounded-md border border-line-strong bg-surface px-3.5 py-2.5 text-base focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none" placeholder="{{ __('Cevap') }}" aria-label="{{ __('Cevap') }}"></textarea>
            </div>
        </template>
    </div>
    <p x-show="!rows.length" class="text-sm text-muted">{{ __('Henüz soru yok.') }}</p>
    <button type="button" class="mt-3 text-sm font-medium text-brand hover:underline disabled:text-muted disabled:no-underline" x-on:click="add()" :disabled="rows.length >= 30">+ {{ __('Soru ekle') }}</button>
    @if ($errors->has('faq') || $errors->has('faq.*'))<p class="mt-1.5 text-sm text-danger">{{ $errors->first('faq') ?: $errors->first('faq.*') }}</p>@endif
</section>
