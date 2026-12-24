<x-layouts.admin :title="__('Takvim')" :subtitle="__('Oturum günleri, canlı dersler, randevular ve takvim kayıtları')">
    <x-slot:actions>
        <x-ui.button :href="route('admin.sessions.index', ['durum' => 'bugun'])" variant="secondary" size="sm"><x-layouts.icon name="clock" class="size-4" /><span class="hidden sm:inline">{{ __('Bugün') }}</span></x-ui.button>
    </x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0">
            <div class="mb-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted">
                <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-brand" aria-hidden="true"></span>{{ __('Etkinlik günü') }}</span>
                <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-accent" aria-hidden="true"></span>{{ __('Canlı ders') }}</span>
                @if (feature('appointments'))<span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-success" aria-hidden="true"></span>{{ __('Randevu') }}</span>@endif
                <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-muted" aria-hidden="true"></span>{{ __('Takvim kaydı') }}</span>
            </div>
            <x-calendar.month :month="$month" :items="$items" :base-url="route('admin.calendar')" />
        </div>

        @can('create', \App\Models\CalendarEvent::class)
            <div>
                <x-admin.section :title="$editing ? __('Kaydı düzenle') : __('Yeni takvim kaydı')" icon="calendar" id="kayit">
                    <form method="POST" action="{{ $editing ? route('admin.calendar.update', $editing) : route('admin.calendar.store') }}" class="space-y-3">
                        @csrf @if ($editing) @method('PUT') @endif
                        <x-ui.input name="title" :label="__('Başlık')" :value="$editing?->title" maxlength="160" required />
                        <x-ui.select name="type" :label="__('Tür')" :options="$types" :value="$editing?->type?->value ?? 'meeting'" />
                        <x-ui.input name="starts_at" type="datetime-local" :label="__('Başlangıç')" :value="$editing?->starts_at?->format('Y-m-d\TH:i') ?? ($month->isSameMonth(now()) ? now()->startOfHour()->addHour() : $month->copy()->setTime(10, 0))->format('Y-m-d\TH:i')" required />
                        <x-ui.input name="ends_at" type="datetime-local" :label="__('Bitiş')" :value="$editing?->ends_at?->format('Y-m-d\TH:i')" />
                        <x-ui.input name="location" :label="__('Yer')" :value="$editing?->location" maxlength="160" />
                        <x-ui.textarea name="notes" :label="__('Not')" rows="3">{{ $editing?->notes }}</x-ui.textarea>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.button type="submit" size="sm">{{ $editing ? __('Kaydet') : __('Ekle') }}</x-ui.button>
                            @if ($editing)<x-ui.button :href="route('admin.calendar', ['ay' => $month->format('Y-m')])" variant="ghost" size="sm">{{ __('Vazgeç') }}</x-ui.button>@endif
                        </div>
                    </form>
                    @if ($editing)
                        <form method="POST" action="{{ route('admin.calendar.destroy', $editing) }}" class="mt-3 border-t border-line pt-3" onsubmit="return confirm('{{ __('Kayıt silinsin mi?') }}')">@csrf @method('DELETE')
                            <x-ui.button type="submit" variant="danger" size="sm">{{ __('Sil') }}</x-ui.button>
                        </form>
                    @endif
                </x-admin.section>
            </div>
        @endcan
    </div>
</x-layouts.admin>
