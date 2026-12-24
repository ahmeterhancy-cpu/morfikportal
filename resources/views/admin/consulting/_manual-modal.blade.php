{{-- Elle randevu penceresi. Açmak için: $dispatch('open-modal-elle-randevu', { date: 'Y-m-d', time: 'H:i' }) --}}
@php($me = auth()->user())
@php($instructorOptions = $me->hasRole('yonetici') ? \App\Models\User::role(['egitmen', 'yonetici'])->orderBy('name')->pluck('name', 'id')->all() : [])
<x-ui.modal name="elle-randevu" :title="__('Elle randevu')">
    <form method="POST" action="{{ route('admin.consulting.appointments.store', array_filter(['egitmen' => request('egitmen')])) }}" class="space-y-3"
          x-data="{
              q: '', results: [], student: null, credit: '', mode: 'online', minutes: 60,
              date: @js(old('date', now()->format('Y-m-d'))), time: @js(old('time', '10:00')),
              async search() {
                  if (this.q.trim().length < 2) { this.results = []; return }
                  const r = await fetch(@js(route('admin.consulting.students')) + '?q=' + encodeURIComponent(this.q), { headers: { Accept: 'application/json' } });
                  this.results = r.ok ? await r.json() : [];
              },
              pick(s) { this.student = s; this.results = []; this.q = ''; const c = s.credits[0]; this.credit = c ? String(c.id) : ''; if (c) this.minutes = c.minutes },
              get creditInfo() { return this.student ? this.student.credits.find(c => String(c.id) === this.credit) : null },
          }"
          x-on:open-modal-elle-randevu.window="if ($event.detail?.date) { date = $event.detail.date; time = $event.detail.time || time }">
        @csrf
        <input type="hidden" name="user_id" :value="student ? student.id : ''">

        <div x-show="!student">
            <x-ui.input name="ogrenci_ara" :label="__('Öğrenci')" x-model="q" x-on:input.debounce.300ms="search()" :placeholder="__('Ad, e-posta veya telefon')" autocomplete="off" />
            <ul class="mt-1 divide-y divide-line rounded-md border border-line" x-show="results.length" x-cloak>
                <template x-for="s in results" :key="s.id">
                    <li><button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-paper" x-on:click="pick(s)">
                        <span class="font-medium" x-text="s.name"></span> <span class="text-muted" x-text="s.email"></span>
                        <span class="block text-xs text-muted" x-text="s.credits.length ? s.credits.length + ' {{ __('paket hakkı') }}' : '{{ __('Hakkı yok') }}'"></span>
                    </button></li>
                </template>
            </ul>
        </div>
        <div x-show="student" x-cloak class="flex items-center justify-between gap-2 rounded-md bg-paper px-3 py-2 text-sm">
            <span><span class="font-medium" x-text="student?.name"></span> <span class="text-muted" x-text="student?.email"></span></span>
            <button type="button" class="text-brand underline" x-on:click="student = null; credit = ''">{{ __('Değiştir') }}</button>
        </div>

        <div x-show="student" x-cloak>
            <label class="mb-1.5 block text-sm font-medium" for="manual-credit">{{ __('Görüşme hakkı') }}</label>
            <select id="manual-credit" name="credit_id" x-model="credit" x-on:change="if (creditInfo) minutes = creditInfo.minutes" class="block h-11 w-full rounded-md border border-line-strong bg-surface px-3 text-base focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                <option value="">{{ __('Haksız kayıt (hak düşmez)') }}</option>
                <template x-for="c in (student ? student.credits : [])" :key="c.id"><option :value="String(c.id)" x-text="c.label"></option></template>
            </select>
        </div>

        @if ($instructorOptions)
            <x-ui.select name="instructor_id" :label="__('Eğitmen')" :value="old('instructor_id', request('egitmen') ?: $me->id)" :options="$instructorOptions" />
        @endif
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <x-ui.input name="date" type="date" :label="__('Tarih')" x-model="date" required />
            <x-ui.input name="time" type="time" :label="__('Saat')" x-model="time" required />
            <x-ui.input name="minutes" type="number" min="15" max="480" :label="__('Süre (dk)')" x-model="minutes" required />
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-ui.select name="mode" :label="__('Görüşme şekli')" x-model="mode" :options="['online' => __('Online'), 'in_person' => __('Yüz yüze')]" />
            <div x-show="mode === 'in_person'"><x-ui.input name="location" :label="__('Şehir')" maxlength="60" /></div>
            <div x-show="mode === 'online'"><x-ui.input name="meeting_url" type="url" :label="__('Görüşme bağlantısı')" placeholder="https://" /></div>
        </div>
        <x-ui.textarea name="notes" :label="__('Not')" rows="2"></x-ui.textarea>
        <x-ui.button type="submit" x-bind:disabled="!student">{{ __('Randevu oluştur') }}</x-ui.button>
    </form>
</x-ui.modal>
