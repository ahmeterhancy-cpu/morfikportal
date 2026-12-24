@php($periods = ['yaklasan' => __('Yaklaşan'), 'bugun' => __('Bugün'), 'gecmis' => __('Geçmiş'), 'tumu' => __('Tümü')])
@php($tones = ['completed' => 'success', 'cancelled' => 'danger', 'no_show' => 'warning', 'scheduled' => 'brand'])
<x-layouts.admin :title="__('Danışmanlık')" :subtitle="__('Randevular, takvim, paketler ve müsaitlik')">
    <x-slot:actions>
        <x-ui.button :href="route('admin.consulting.export', request()->query())" variant="secondary" size="sm"><x-layouts.icon name="download" class="size-4" /><span class="hidden sm:inline">{{ __('CSV') }}</span></x-ui.button>
        @can('create', \App\Models\Appointment::class)<x-ui.button size="sm" x-data x-on:click="$dispatch('open-modal-elle-randevu')"><x-layouts.icon name="plus" class="size-4" /><span class="hidden sm:inline">{{ __('Elle randevu') }}</span><span class="sr-only sm:hidden">{{ __('Elle randevu') }}</span></x-ui.button>@endcan
    </x-slot:actions>
    @include('admin.consulting._tabs', ['tab' => 'randevular'])

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-admin.stat :label="__('Bugün')" :value="$stats['today']" icon="clock" :href="route('admin.consulting.appointments', ['donem' => 'bugun'])" />
        <x-admin.stat :label="__('Bu hafta')" :value="$stats['week']" icon="calendar" tone="accent" :href="route('admin.consulting.calendar')" />
        <x-admin.stat :label="__('Planlı')" :value="$stats['upcoming']" icon="check" tone="success" />
        <x-admin.stat :label="__('Gelmeme (90 gün)')" :value="'%'.$stats['no_show']" icon="user" tone="warning" />
    </div>

    <nav class="-mx-1 mt-6 flex gap-1 overflow-x-auto border-b border-line px-1" aria-label="{{ __('Dönem') }}">
        @foreach ($periods as $key => $label)
            <a href="{{ request()->fullUrlWithQuery(['donem' => $key, 'page' => null]) }}" @if ($filters['donem'] === $key) aria-current="page" @endif
               @class(['inline-flex shrink-0 items-center whitespace-nowrap border-b-2 px-3 py-2.5 text-sm', 'border-brand font-medium text-brand' => $filters['donem'] === $key, 'border-transparent text-muted hover:text-ink' => $filters['donem'] !== $key])>{{ $label }}</a>
        @endforeach
    </nav>

    <form method="GET" class="mt-4 flex flex-wrap items-end gap-2">
        <input type="hidden" name="donem" value="{{ $filters['donem'] }}">
        <div class="w-full sm:w-56"><x-ui.input name="q" :value="$filters['q']" :placeholder="__('Öğrenci ara…')" aria-label="{{ __('Öğrenci ara') }}" /></div>
        <div class="w-full sm:w-56"><x-ui.select name="durum" aria-label="{{ __('Durum') }}" :value="$filters['durum']" :options="\App\Enums\AppointmentStatus::options()" :placeholder="__('Tüm durumlar')" /></div>
        @if ($instructors->isNotEmpty())<div class="w-full sm:w-56"><x-ui.select name="egitmen" aria-label="{{ __('Eğitmen') }}" :value="$filters['egitmen']" :options="$instructors->all()" :placeholder="__('Tüm eğitmenler')" /></div>@endif
        <div class="w-full sm:w-56"><x-ui.input name="baslangic" type="date" :value="$filters['baslangic']" aria-label="{{ __('Başlangıç tarihi') }}" /></div>
        <div class="w-full sm:w-56"><x-ui.input name="bitis" type="date" :value="$filters['bitis']" aria-label="{{ __('Bitiş tarihi') }}" /></div>
        <x-ui.button type="submit" variant="secondary">{{ __('Uygula') }}</x-ui.button>
    </form>

    <div class="mt-5 space-y-3">
        @forelse ($appointments as $a)
            <x-ui.card padding="p-4" class="space-y-3">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-medium"><a href="{{ route('admin.consulting.calendar', ['tarih' => $a->starts_at->format('Y-m-d'), 'randevu' => $a->id]) }}" class="hover:text-brand">{{ tr_date($a->starts_at) }} {{ $a->starts_at->format('H:i') }}–{{ $a->ends_at->format('H:i') }}</a> · {{ $a->user?->name }}</p>
                        <p class="break-words text-sm text-muted">{{ $a->credit?->package?->title ?? __('Haksız kayıt') }} · {{ __('Eğitmen') }}: {{ $a->instructor?->name }} · <strong class="font-medium text-ink">{{ $a->mode === 'in_person' ? __('Yüz yüze').($a->location ? ' – '.$a->location : '') : __('Online') }}</strong>@if ($a->user?->phone) · {{ $a->user->phone }}@endif</p>
                        @if ($a->creator || $a->reschedule_count || $a->rescheduled_at)<p class="text-xs text-muted">@if ($a->creator){{ __('Elle: :n', ['n' => $a->creator->name]) }}@endif @if ($a->rescheduled_at) · {{ __('Ertelendi :d', ['d' => tr_date($a->rescheduled_at)]) }}@endif</p>@endif
                    </div>
                    <x-ui.badge :tone="$tones[$a->status->value] ?? 'brand'">{{ $a->status->label() }}</x-ui.badge>
                </div>
                @if ($a->status !== \App\Enums\AppointmentStatus::Cancelled && auth()->user()->can('manage', $a))
                    <details class="rounded-md border border-line"><summary class="cursor-pointer px-3 py-2 text-sm text-brand">{{ __('Düzenle') }}</summary>
                        <div class="max-w-xl border-t border-line p-3">@include('admin.consulting._appointment-actions', ['a' => $a])</div></details>
                @endif
            </x-ui.card>
        @empty<x-ui.empty :title="__('Randevu yok')" />@endforelse
    </div>
    <div class="mt-6">{{ $appointments->links() }}</div>

    @can('create', \App\Models\Appointment::class)@include('admin.consulting._manual-modal')@endcan
</x-layouts.admin>
