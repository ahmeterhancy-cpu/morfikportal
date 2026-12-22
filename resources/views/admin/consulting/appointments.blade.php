<x-layouts.admin :title="__('Danışmanlık')">
    @include('admin.consulting._tabs', ['tab' => 'randevular'])
    <form method="GET" class="mb-4 flex gap-2"><div class="w-48"><x-ui.select name="durum" aria-label="{{ __('Durum') }}" :value="$durum" :options="\App\Enums\AppointmentStatus::options()" :placeholder="__('Tüm durumlar')" onchange="this.form.submit()" /></div></form>
    <div class="space-y-3">
        @forelse ($appointments as $a)
            <x-ui.card padding="p-4" class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2"><div><p class="font-medium">{{ tr_date($a->starts_at) }} {{ $a->starts_at->format('H:i') }}–{{ $a->ends_at->format('H:i') }}</p><p class="text-sm text-muted">{{ $a->user->name }} · {{ $a->user->phone }} · {{ __('Eğitmen') }}: {{ $a->instructor->name }} · <strong class="font-medium text-ink">{{ $a->mode === 'in_person' ? __('Yüz yüze').($a->location ? ' – '.$a->location : '') : __('Online') }}</strong></p></div><x-ui.badge :tone="match($a->status->value) { 'completed' => 'success', 'cancelled' => 'danger', 'no_show' => 'warning', default => 'brand' }">{{ $a->status->label() }}</x-ui.badge></div>
                @if ($a->status !== \App\Enums\AppointmentStatus::Cancelled)
                    <details class="rounded-md border border-line"><summary class="cursor-pointer px-3 py-2 text-sm text-brand">{{ __('Düzenle') }}</summary>
                        <div class="space-y-3 border-t border-line p-3">
                            <form method="POST" action="{{ route('admin.consulting.appointments.update', $a) }}" class="grid gap-3 sm:grid-cols-3">@csrf @method('PUT')
                                <x-ui.select name="status" :label="__('Durum')" :value="$a->status->value" :options="['scheduled' => __('Planlandı'), 'completed' => __('Tamamlandı'), 'no_show' => __('Gelmedi')]" />
                                <div class="sm:col-span-2"><x-ui.input name="meeting_url" type="url" :label="__('Görüşme bağlantısı')" :value="$a->meeting_url" /></div>
                                <div class="sm:col-span-3"><x-ui.textarea name="notes" :label="__('Not')" rows="2">{{ $a->notes }}</x-ui.textarea></div>
                                <x-ui.button type="submit" size="sm">{{ __('Kaydet') }}</x-ui.button>
                            </form>
                            @if ($a->status === \App\Enums\AppointmentStatus::Scheduled)<form method="POST" action="{{ route('admin.consulting.appointments.cancel', $a) }}" class="flex items-center gap-3" onsubmit="return confirm('{{ __('Randevu iptal edilsin mi?') }}')">@csrf<input type="hidden" name="iade" value="1"><x-ui.button type="submit" size="sm" variant="danger">{{ __('İptal et ve hakkı iade et') }}</x-ui.button></form>@endif
                        </div></details>
                @endif
            </x-ui.card>
        @empty<x-ui.empty :title="__('Randevu yok')" />@endforelse
    </div>
    <div class="mt-6">{{ $appointments->links() }}</div>
</x-layouts.admin>
