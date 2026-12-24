{{-- Eğitmenler: aranabilir seçici, sıralama (yukarı/aşağı), ilk kişi sorumlu. Eğitmen kendini çıkaramaz. --}}
@php
    $me = auth()->id();
    $selected = old('instructor_ids')
        ?? ($courseInstructors->isNotEmpty() ? $courseInstructors->pluck('id')->all() : ($isAdmin ? [] : [$me]));
    $picker = [
        'all' => $instructors,
        'ids' => array_values(array_map('intval', (array) $selected)),
        'locked' => $isAdmin ? null : $me,
        'max' => \App\Models\Course::MAX_INSTRUCTORS,
    ];
@endphp
<div x-data="instructorPicker(@js($picker))">
    <input type="hidden" name="instructors_present" value="1">
    <template x-for="id in ids" :key="id"><input type="hidden" name="instructor_ids[]" :value="id"></template>
    <input type="hidden" x-ref="sentinel" value="">

    <x-ui.label for="kb-instructor-search">{{ __('Eğitmenler') }} *</x-ui.label>
    <ol class="space-y-1.5" x-show="ids.length" aria-label="{{ __('Seçilen eğitmenler') }}">
        <template x-for="(id, i) in ids" :key="id">
            <li class="flex min-w-0 items-center gap-2 rounded-md border border-line bg-surface px-2.5 py-1.5">
                <span class="w-5 shrink-0 text-center text-xs tabular-nums text-muted" x-text="i + 1"></span>
                <span class="min-w-0 flex-1 truncate text-sm font-medium" x-text="nameOf(id)"></span>
                <x-ui.badge tone="brand" x-show="i === 0" class="shrink-0">{{ __('Sorumlu') }}</x-ui.badge>
                <span class="flex shrink-0 items-center">
                    <button type="button" class="grid size-8 place-items-center rounded text-muted hover:bg-paper hover:text-ink disabled:opacity-30" x-on:click="move(i, -1)" :disabled="i === 0" :aria-label="@js(__('Yukarı taşı')) + ': ' + nameOf(id)"><x-layouts.icon name="arrow-up" class="size-4" /></button>
                    <button type="button" class="grid size-8 place-items-center rounded text-muted hover:bg-paper hover:text-ink disabled:opacity-30" x-on:click="move(i, 1)" :disabled="i === ids.length - 1" :aria-label="@js(__('Aşağı taşı')) + ': ' + nameOf(id)"><x-layouts.icon name="arrow-up" class="size-4 rotate-180" /></button>
                    <button type="button" class="grid size-8 place-items-center rounded text-muted hover:bg-paper hover:text-danger disabled:opacity-30" x-on:click="remove(i)" :disabled="id === locked" :aria-label="@js(__('Kaldır')) + ': ' + nameOf(id)"><x-layouts.icon name="x" class="size-4" /></button>
                </span>
            </li>
        </template>
    </ol>

    <div class="relative mt-2" data-no-dirty x-show="ids.length < max" x-on:click.outside="open = false">
        <input id="kb-instructor-search" type="search" x-model="q" x-on:focus="open = true" x-on:input="open = true" x-on:keydown.enter.prevent="matches.length && add(matches[0].id)" x-on:keydown.escape="open = false"
            autocomplete="off" role="combobox" aria-autocomplete="list" aria-controls="kb-instructor-list" :aria-expanded="(open && matches.length > 0).toString()"
            class="{{ $field }}" placeholder="{{ __('Eğitmen ara ve ekle') }}">
        <ul id="kb-instructor-list" role="listbox" x-show="open && matches.length" x-cloak class="absolute inset-x-0 z-20 mt-1 max-h-60 overflow-y-auto rounded-md border border-line bg-surface py-1 shadow-card">
            <template x-for="m in matches" :key="m.id">
                <li role="option"><button type="button" class="block w-full truncate px-3.5 py-2 text-left text-sm hover:bg-paper" x-on:click="add(m.id)" x-text="m.name"></button></li>
            </template>
        </ul>
        <p x-show="open && q && !matches.length" x-cloak class="mt-1.5 text-sm text-muted">{{ __('Eşleşen eğitmen yok.') }}</p>
    </div>
    @if ($errors->has('instructor_ids') || $errors->has('instructor_ids.*'))<p class="mt-1.5 text-sm text-danger">{{ $errors->first('instructor_ids') ?: $errors->first('instructor_ids.*') }}</p>@endif
</div>

@pushOnce('scripts')
<script>
document.addEventListener('alpine:init', () => {
    // Kurs Oluşturucu › Eğitmenler: sıralı liste, ilk = sorumlu. Değişiklik formu "kaydedilmemiş" işaretler (otomatik kayıt dahil).
    window.Alpine.data('instructorPicker', (cfg) => ({
        ...cfg, q: '', open: false,
        get matches() {
            const q = this.q.trim().toLocaleLowerCase('tr');
            return this.all.filter((u) => !this.ids.includes(u.id) && (!q || u.name.toLocaleLowerCase('tr').includes(q))).slice(0, 8);
        },
        nameOf(id) { return (this.all.find((u) => u.id === id) || {}).name || '#' + id; },
        add(id) { if (this.ids.length >= this.max || this.ids.includes(id)) return; this.ids.push(id); this.q = ''; this.open = false; this.changed(); },
        remove(i) { if (this.ids[i] === this.locked) return; this.ids.splice(i, 1); this.changed(); },
        move(i, d) { const j = i + d; if (j < 0 || j >= this.ids.length) return; [this.ids[i], this.ids[j]] = [this.ids[j], this.ids[i]]; this.changed(); },
        changed() { this.$nextTick(() => this.$refs.sentinel.dispatchEvent(new Event('change', { bubbles: true }))); },
    }));
});
</script>
@endPushOnce
