@php
    $initialDays = old('days', $s
        ? $s->days->map(fn ($d) => ['id' => $d->id, 'date' => $d->starts_at->format('Y-m-d'), 'start' => $d->starts_at->format('H:i'), 'end' => $d->ends_at->format('H:i'), 'label' => $d->label])->values()->all()
        : [['id' => null, 'date' => '', 'start' => '10:00', 'end' => '17:00', 'label' => '']]);
    $locked = $s ? $s->days->filter(fn ($d) => $d->attendances_count ?? $d->attendances()->exists())->pluck('id')->all() : [];
@endphp
<form method="POST" action="{{ $action }}" class="space-y-4"
    x-data="{ days: @js(array_values($initialDays)), locked: @js($locked),
        add() { const last = this.days[this.days.length - 1]; let date = ''; if (last && last.date) { const d = new Date(last.date + 'T12:00:00'); d.setDate(d.getDate() + 1); date = d.toISOString().slice(0, 10); } this.days.push({ id: null, date, start: last ? last.start : '10:00', end: last ? last.end : '17:00', label: '' }); },
        remove(i) { this.days.splice(i, 1); } }">
    @csrf @if ($method !== 'POST') @method($method) @endif

    <div>
        <div class="mb-2 flex items-center justify-between gap-3">
            <p class="text-sm font-medium">{{ __('Günler') }} <span class="text-muted" x-text="'(' + days.length + ')'"></span></p>
            <button type="button" class="text-sm font-medium text-brand hover:underline" x-on:click="add()" x-show="days.length < {{ \App\Services\Events\SessionDays::MAX_DAYS }}">+ {{ __('Gün ekle') }}</button>
        </div>
        @error('days')<p class="mb-2 text-sm text-danger">{{ $message }}</p>@enderror
        <div class="space-y-2">
            <template x-for="(day, i) in days" :key="i">
                <div class="grid grid-cols-2 gap-2 rounded-md border border-line bg-paper/50 p-2 sm:grid-cols-[minmax(0,10rem)_6.5rem_6.5rem_minmax(0,1fr)_auto] sm:items-end">
                    <input type="hidden" :name="`days[${i}][id]`" :value="day.id ?? ''">
                    <label class="col-span-2 block sm:col-span-1"><span class="block text-xs text-muted">{{ __('Tarih') }}</span>
                        <input type="date" :name="`days[${i}][date]`" x-model="day.date" required class="block h-10 w-full rounded-md border border-line-strong bg-surface px-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"></label>
                    <label class="block"><span class="block text-xs text-muted">{{ __('Başlangıç') }}</span>
                        <input type="time" :name="`days[${i}][start]`" x-model="day.start" required class="block h-10 w-full rounded-md border border-line-strong bg-surface px-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"></label>
                    <label class="block"><span class="block text-xs text-muted">{{ __('Bitiş') }}</span>
                        <input type="time" :name="`days[${i}][end]`" x-model="day.end" required class="block h-10 w-full rounded-md border border-line-strong bg-surface px-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"></label>
                    <label class="col-span-2 block sm:col-span-1"><span class="block text-xs text-muted">{{ __('Etiket (isteğe bağlı)') }}</span>
                        <input type="text" maxlength="120" :name="`days[${i}][label]`" x-model="day.label" :placeholder="(i + 1) + '. {{ __('gün') }}'" class="block h-10 w-full rounded-md border border-line-strong bg-surface px-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"></label>
                    <div class="col-span-2 flex justify-end sm:col-span-1">
                        <button type="button" class="grid size-10 place-items-center rounded-md text-muted hover:bg-danger-50 hover:text-danger disabled:pointer-events-none disabled:opacity-40" x-on:click="remove(i)" :disabled="days.length === 1 || (day.id && locked.includes(day.id))" :title="day.id && locked.includes(day.id) ? '{{ __('Yoklaması alınmış gün silinemez') }}' : '{{ __('Günü kaldır') }}'" aria-label="{{ __('Günü kaldır') }}"><x-layouts.icon name="x" class="size-4" /></button>
                    </div>
                </div>
            </template>
        </div>
        @foreach ($errors->getMessages() as $key => $messages)
            @if (str_starts_with($key, 'days.'))<p class="mt-1 text-sm text-danger">{{ $messages[0] }}</p>@break @endif
        @endforeach
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
        <x-ui.input name="venue" :label="__('Mekân')" :value="$s ? $s->venue : ($defaults['venue'] ?? null)" />
        <x-ui.input name="capacity" type="number" :label="__('Kontenjan (boş = sınırsız)')" :value="$s ? $s->capacity : ($defaults['capacity'] ?? null)" />
        <x-ui.input name="price" :label="__('Oturum fiyatı ₺ (boş = kurs fiyatı)')" :value="$s?->price !== null ? number_format($s->price / 100, 2, ',', '.') : ''" inputmode="decimal" />
    </div>
    <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_14rem]">
        <x-ui.input name="meeting_url" type="url" :label="__('Online toplantı bağlantısı')" :value="$s?->meeting_url" placeholder="https://zoom.us/j/..." />
        <x-ui.input name="min_attendance_days" type="number" min="1" :max="\App\Services\Events\SessionDays::MAX_DAYS" :label="__('Sertifika için gün (boş = tümü)')" :value="$s?->min_attendance_days" />
    </div>
    <x-ui.checkbox name="waitlist_enabled" :checked="$s?->waitlist_enabled ?? true">{{ __('Bekleme listesi açık') }}</x-ui.checkbox>
    <x-ui.button type="submit" size="sm">{{ $method === 'POST' ? __('Oturum ekle') : __('Kaydet') }}</x-ui.button>
</form>
