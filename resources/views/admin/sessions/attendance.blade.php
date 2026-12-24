<x-layouts.admin :title="__('Yoklama')" :subtitle="$course->title.' · '.tr_date_long($session->starts_at, $session->ends_at)">
    <x-slot:actions>
        <x-ui.button :href="route('admin.sessions.attendance.export', $session)" variant="secondary" size="sm"><x-layouts.icon name="download" class="size-4" /><span class="hidden sm:inline">{{ __('CSV') }}</span></x-ui.button>
    </x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="mx-auto max-w-3xl" x-data="attendanceSheet({{ $present }})">
        @if ($session->isMultiDay())
            <nav class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1" aria-label="{{ __('Gün seçimi') }}">
                @foreach ($session->days as $d)
                    <a href="{{ route('admin.sessions.attendance', [$session, 'gun' => $d->id]) }}" @if ($d->id === $day->id) aria-current="page" @endif
                        @class(['flex min-h-11 shrink-0 flex-col justify-center rounded-md border px-3 py-1.5 text-sm', 'border-brand bg-brand text-white' => $d->id === $day->id, 'border-line-strong bg-surface hover:border-brand' => $d->id !== $day->id])>
                        <span class="font-medium">{{ $d->displayLabel($loop->iteration) }}@if ($d->isToday()) · {{ __('Bugün') }}@endif</span>
                        <span @class(['text-xs tabular-nums', 'text-white/80' => $d->id === $day->id, 'text-muted' => $d->id !== $day->id])>{{ $perDay[$d->id] ?? 0 }} / {{ $tickets->count() }}</span>
                    </a>
                @endforeach
            </nav>
        @endif

        <div class="mt-4 grid grid-cols-3 gap-3">
            <div class="rounded-lg border border-line bg-surface p-3 text-center shadow-card"><p class="text-xs text-muted">{{ __('Gelen') }}</p><p class="text-2xl font-semibold tabular-nums"><span x-text="present">{{ $present }}</span><span class="text-base text-muted"> / {{ $tickets->count() }}</span></p></div>
            <div class="rounded-lg border border-line bg-surface p-3 text-center shadow-card"><p class="text-xs text-muted">{{ __('Oran') }}</p><p class="text-2xl font-semibold tabular-nums" x-text="{{ $tickets->count() }} ? '%' + Math.round(present * 100 / {{ $tickets->count() }}) : '—'">{{ $tickets->count() ? '%'.round($present * 100 / $tickets->count()) : '—' }}</p></div>
            <div class="rounded-lg border border-line bg-surface p-3 text-center shadow-card"><p class="text-xs text-muted">{{ __('Sertifika şartı') }}</p><p class="text-2xl font-semibold tabular-nums">{{ $eligible }}<span class="text-base text-muted"> / {{ $tickets->count() }}</span></p></div>
        </div>
        <p class="mt-2 text-xs text-muted">{{ $day->whenLabel() }}@if ($session->isMultiDay()) · {{ __('Sertifika: en az :n gün', ['n' => $required]) }}@endif</p>

        <div class="mt-4"><x-ui.input name="q" type="search" x-model="search" :placeholder="__('Ad, e-posta veya bilet kodu ara')" :aria-label="__('Ara')" class="!h-11" /></div>

        <ul class="mt-3 divide-y divide-line overflow-hidden rounded-lg border border-line bg-surface shadow-card">
            @forelse ($tickets as $t)
                @php($a = $t->attendances->firstWhere('event_session_day_id', $day->id))
                @php($count = $t->attendances->pluck('event_session_day_id')->unique()->count())
                <li x-data="{ on: {{ $a ? 'true' : 'false' }}, busy: false }" x-show="match(@js(mb_strtolower($t->user->name.' '.$t->user->email.' '.$t->code)))">
                    <form method="POST" action="{{ route('admin.sessions.attendance.toggle', $session) }}" class="flex items-center gap-3 px-4 py-3" x-on:submit.prevent="toggle($el, $data)">
                        @csrf
                        <input type="hidden" name="ticket_id" value="{{ $t->id }}"><input type="hidden" name="gun" value="{{ $day->id }}">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">{{ $t->user->name }}</p>
                            <p class="truncate text-xs text-muted">{{ $t->code }}@if ($t->user->phone) · {{ $t->user->phone }}@endif @if ($session->isMultiDay()) · {{ __(':n/:t gün', ['n' => $count, 't' => $session->days->count()]) }}@endif</p>
                        </div>
                        <button type="submit" :disabled="busy" :aria-pressed="on.toString()" aria-pressed="{{ $a ? 'true' : 'false' }}"
                            class="inline-flex h-11 min-w-28 shrink-0 items-center justify-center gap-1.5 rounded-md border px-3 text-sm font-medium transition-colors disabled:opacity-60"
                            :class="on ? 'border-success bg-success-50 text-success' : 'border-line-strong bg-surface text-ink hover:border-brand hover:text-brand'">
                            <span x-text="on ? '{{ __('Geldi') }}' : '{{ __('Giriş yap') }}'">{{ $a ? __('Geldi') : __('Giriş yap') }}</span>
                        </button>
                    </form>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-muted">{{ __('Henüz bilet yok.') }}</li>
            @endforelse
        </ul>
        <div class="mt-4 flex flex-wrap gap-2">
            <x-ui.button :href="route('admin.sessions.show', $session)" variant="ghost" size="sm">← {{ __('Katılımcılar') }}</x-ui.button>
        </div>
    </div>

    <script>
        function attendanceSheet(present) {
            return {
                present, search: '',
                match(text) { const q = this.search.trim().toLocaleLowerCase('tr'); return q === '' || text.includes(q); },
                async toggle(form, row) {
                    if (row.busy) return;
                    row.busy = true;
                    try {
                        const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                        if (! res.ok) { form.submit(); return; }
                        const data = await res.json();
                        row.on = data.present;
                        this.present = data.count;
                    } catch (e) { form.submit(); } finally { row.busy = false; }
                },
            };
        }
    </script>
</x-layouts.admin>
