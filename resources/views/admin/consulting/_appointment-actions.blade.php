{{-- Randevu işlemleri: durum/not, görüşme bağlantısı, erteleme, iptal. $a = Appointment --}}
@php($scheduled = $a->status === \App\Enums\AppointmentStatus::Scheduled)
@php($keep = array_filter(['egitmen' => request('egitmen'), 'gorunum' => request('gorunum')]))
<div class="space-y-4">
    <form method="POST" action="{{ route('admin.consulting.appointments.update', $a) }}" class="grid gap-3">@csrf @method('PUT')
        <x-ui.select name="status" :label="__('Durum')" :value="$a->status->value" :options="['scheduled' => __('Planlandı'), 'completed' => __('Tamamlandı'), 'no_show' => __('Gelmedi')]" />
        <input type="hidden" name="meeting_url" value="{{ $a->meeting_url }}">
        <div><x-ui.textarea name="notes" :label="__('Seans notu')" rows="2">{{ $a->notes }}</x-ui.textarea></div>
        <div><x-ui.button type="submit" size="sm">{{ __('Kaydet') }}</x-ui.button></div>
    </form>

    @if ($scheduled && $a->mode !== 'in_person')
        <form method="POST" action="{{ route('admin.consulting.appointments.link', $a) }}" class="border-t border-line pt-4" x-data>@csrf
            <div class="flex flex-wrap items-end gap-2">
                <div class="w-full"><x-ui.input name="meeting_url" type="url" :label="__('Görüşme bağlantısı')" :value="$a->meeting_url" placeholder="https://" /></div>
                <x-ui.button type="submit" size="sm" variant="secondary">{{ __('Kaydet') }}</x-ui.button>
                <x-ui.button type="submit" size="sm" variant="ghost" x-on:click="$el.form.querySelector('[name=meeting_url]').value = ''">{{ __('Otomatik oluştur') }}</x-ui.button>
            </div>
        </form>
    @endif

    @if ($scheduled)
        <form method="POST" action="{{ route('admin.consulting.appointments.reschedule', [$a] + $keep) }}" class="border-t border-line pt-4">@csrf
            <p class="mb-2 text-sm font-medium">{{ __('Ertele') }}</p>
            <div class="grid grid-cols-2 gap-3">
                <x-ui.input name="date" type="date" :label="__('Tarih')" :value="$a->starts_at->format('Y-m-d')" required />
                <x-ui.input name="time" type="time" :label="__('Saat')" :value="$a->starts_at->format('H:i')" required />
                <x-ui.input name="minutes" type="number" min="15" max="480" :label="__('Süre (dk)')" :value="$a->durationMinutes()" />
                <div class="flex items-end"><x-ui.button type="submit" size="sm" variant="secondary">{{ __('Taşı') }}</x-ui.button></div>
            </div>
        </form>
        <form method="POST" action="{{ route('admin.consulting.appointments.cancel', $a) }}" class="flex flex-wrap items-center gap-3 border-t border-line pt-4" onsubmit="return confirm('{{ __('Randevu iptal edilsin mi?') }}')">@csrf
            <label class="inline-flex items-center gap-2 text-sm"><input type="hidden" name="iade" value="0"><input type="checkbox" name="iade" value="1" checked class="size-4 rounded border-line-strong text-brand">{{ __('Görüşme hakkını iade et') }}</label>
            <x-ui.button type="submit" size="sm" variant="danger">{{ __('İptal et') }}</x-ui.button>
        </form>
    @endif
</div>
