<x-layouts.admin :title="$course->title">
    @include('admin.partials.course-tabs', ['course' => $course, 'tab' => 'oturumlar'])
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    <div class="max-w-5xl space-y-4">
        @foreach ($sessions as $s)
            <x-ui.card padding="p-4" class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-medium">{{ tr_date_long($s->starts_at, $s->ends_at) }}@if ($s->isMultiDay()) · {{ __(':n gün', ['n' => $s->days->count()]) }}@else · {{ $s->starts_at->format('H:i') }}–{{ $s->ends_at->format('H:i') }}@endif</p>
                        <p class="text-sm text-muted">{{ $s->venue }}@if ($s->isMultiDay() && $s->min_attendance_days) · {{ __('Sertifika: en az :n gün', ['n' => $s->requiredAttendanceDays()]) }}@endif</p>
                        @if ($s->isMultiDay())<p class="mt-1 text-xs text-muted">@foreach ($s->days as $d){{ $d->displayLabel($loop->iteration) }} {{ $d->starts_at->format('H:i') }}–{{ $d->ends_at->format('H:i') }}@unless ($loop->last) · @endunless @endforeach</p>@endif
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-sm"><x-ui.badge :tone="$s->status === \App\Enums\EventSessionStatus::Cancelled ? 'danger' : 'brand'">{{ $s->status->label() }}</x-ui.badge><span>{{ $s->sold_count }} / {{ $s->capacity ?? '∞' }}</span>@if ($s->waiting_count)<x-ui.badge tone="accent">{{ __(':n bekliyor', ['n' => $s->waiting_count]) }}</x-ui.badge>@endif
                        <x-ui.button :href="route('admin.sessions.attendance', $s)" size="sm" variant="secondary">{{ __('Yoklama') }}</x-ui.button>
                        <x-ui.button :href="route('admin.sessions.show', $s)" size="sm" variant="secondary">{{ __('Katılımcılar') }}</x-ui.button></div>
                </div>
                @can('update', $course)
                <details class="rounded-md border border-line"><summary class="cursor-pointer px-3 py-2 text-sm text-brand">{{ __('Düzenle') }}</summary>
                    <div class="border-t border-line p-3">@include('admin.events._session-form', ['action' => route('admin.sessions.update', $s), 'method' => 'PUT', 's' => $s])
                        <form method="POST" action="{{ route('admin.sessions.destroy', $s) }}" class="mt-3" onsubmit="return confirm('{{ __('Oturum silinsin/iptal edilsin mi?') }}')">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Sil / iptal et') }}</x-ui.button></form></div>
                </details>
                @endcan
            </x-ui.card>
        @endforeach
        @can('update', $course)
        <x-ui.card><h2 class="text-lg">{{ __('Yeni oturum') }}</h2><div class="mt-3">@include('admin.events._session-form', ['action' => route('admin.events.sessions.store', $course), 'method' => 'POST', 's' => null])</div></x-ui.card>
        @endcan
    </div>
</x-layouts.admin>
