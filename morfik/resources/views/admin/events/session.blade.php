<x-layouts.admin :title="$course->title" :subtitle="tr_date_long($session->starts_at, $session->ends_at).($session->isMultiDay() ? ' · '.__(':n gün', ['n' => $session->days->count()]) : '')">
    <x-slot:actions>
        <x-ui.button :href="route('admin.sessions.attendance', $session)" size="sm"><x-layouts.icon name="ticket" class="size-4" />{{ __('Yoklama') }}</x-ui.button>
    </x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @php($active = $tickets->where('status', '!=', \App\Enums\TicketStatus::Cancelled))
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div><h2 class="text-xl">{{ tr_date_long($session->starts_at, $session->ends_at) }}</h2><p class="text-sm text-muted">{{ $session->venue }} · {{ $active->count() }} / {{ $session->capacity ?? '∞' }} {{ __('bilet') }} · {{ $tickets->filter(fn ($t) => $t->attendances->isNotEmpty())->count() }} {{ __('giriş') }}@if ($day && $session->isMultiDay()) · {{ __('Bugün: :n', ['n' => $tickets->filter(fn ($t) => $t->attendances->contains('event_session_day_id', $day->id))->count()]) }}@endif</p></div>
        <div class="flex flex-wrap gap-2"><x-ui.button :href="route('admin.events.sessions', $course)" variant="ghost" size="sm">← {{ __('Oturumlar') }}</x-ui.button><x-ui.button :href="route('admin.sessions.export', $session)" variant="secondary" size="sm">{{ __('CSV indir') }}</x-ui.button>@if ($session->isMultiDay())<x-ui.button :href="route('admin.sessions.attendance.export', $session)" variant="secondary" size="sm">{{ __('Gün bazlı yoklama CSV') }}</x-ui.button>@endif</div>
    </div>
    <div class="mt-5 overflow-x-auto rounded-lg border border-line bg-surface">
        <table class="w-full text-left text-sm"><thead class="border-b border-line bg-paper text-muted"><tr><th class="px-4 py-3">{{ __('Katılımcı') }}</th><th class="px-4 py-3">{{ __('Bilet') }}</th><th class="px-4 py-3">{{ __('Durum') }}</th><th class="px-4 py-3"></th></tr></thead>
            <tbody>@forelse ($tickets as $t)
                @php($onDay = $day ? $t->attendances->firstWhere('event_session_day_id', $day->id) : null)
                <tr class="border-b border-line last:border-0"><td class="px-4 py-3"><p class="font-medium">{{ $t->user->name }}</p><p class="text-xs text-muted">{{ $t->user->email }} {{ $t->user->phone }}</p></td><td class="px-4 py-3 font-mono text-xs">{{ $t->code }}</td>
                    <td class="px-4 py-3"><div class="flex flex-wrap items-center gap-1.5"><x-ui.badge :tone="match($t->status->value) { 'used' => 'success', 'cancelled' => 'danger', default => 'brand' }">{{ $onDay ? __('Giriş: :h', ['h' => $onDay->checked_in_at->format('H:i')]) : $t->status->label() }}</x-ui.badge>@if ($session->isMultiDay())<span class="text-xs tabular-nums text-muted">{{ __(':n/:t gün', ['n' => $t->attendances->pluck('event_session_day_id')->unique()->count(), 't' => $session->days->count()]) }}</span>@endif</div></td>
                    <td class="px-4 py-3"><div class="flex justify-end gap-2">
                        @if ($t->status !== \App\Enums\TicketStatus::Cancelled)
                            @if ($day)
                                @if ($onDay)<form method="POST" action="{{ route('admin.tickets.undo', [$t, 'gun' => $day->id]) }}">@csrf @method('DELETE')<x-ui.button type="submit" size="sm" variant="ghost">{{ __('Geri al') }}</x-ui.button></form>@else<form method="POST" action="{{ route('admin.tickets.checkin', [$t, 'gun' => $day->id]) }}">@csrf<x-ui.button type="submit" size="sm">{{ __('Giriş yap') }}</x-ui.button></form>@endif
                            @else
                                <x-ui.button :href="route('admin.sessions.attendance', $session)" size="sm" variant="secondary">{{ __('Yoklama') }}</x-ui.button>
                            @endif
                            @can('update', $course)<form method="POST" action="{{ route('admin.tickets.cancel', $t) }}" onsubmit="return confirm('{{ __('Bilet iptal edilsin mi?') }}')">@csrf<x-ui.button type="submit" size="sm" variant="ghost">{{ __('İptal') }}</x-ui.button></form>@endcan
                        @endif</div></td></tr>
            @empty<tr><td colspan="4" class="px-4 py-10 text-center text-muted">{{ __('Henüz bilet yok.') }}</td></tr>@endforelse</tbody></table>
    </div>
    @if ($waitlist->isNotEmpty())
        <h2 class="mt-8 text-xl">{{ __('Bekleme listesi') }}</h2>
        <ol class="mt-3 max-w-xl space-y-2 text-sm">@foreach ($waitlist as $w)<li class="flex items-center justify-between rounded-md border border-line bg-surface px-3 py-2"><span>{{ $loop->iteration }}. {{ $w->user->name }}</span><x-ui.badge :tone="$w->status->value === 'offered' ? 'accent' : 'neutral'">{{ $w->status->value === 'offered' ? __('Teklif: :t\'e kadar', ['t' => $w->expires_at->format('d.m H:i')]) : $w->status->label() }}</x-ui.badge></li>@endforeach</ol>
    @endif
</x-layouts.admin>
