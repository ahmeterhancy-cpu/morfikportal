<x-layouts.admin :title="__('Bilet')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @php($multi = $session->isMultiDay())
    <div class="max-w-md space-y-4">
        <x-ui.card class="space-y-3">
            <p class="text-sm text-muted">{{ $session->course->title }} · {{ tr_date_long($session->starts_at, $multi ? $session->ends_at : null) }}</p>
            <p class="break-words text-2xl font-semibold">{{ $ticket->user->name }}</p>
            <div class="flex flex-wrap items-center gap-2"><span class="font-mono text-sm">{{ $ticket->code }}</span>@if ($multi)<x-ui.badge tone="brand">{{ __(':n/:t gün katıldı', ['n' => $attended, 't' => $session->days->count()]) }}</x-ui.badge>@endif</div>
            @if ($ticket->status === \App\Enums\TicketStatus::Cancelled)
                <x-ui.alert tone="danger">{{ __('Bu bilet iptal edilmiş.') }}</x-ui.alert>
            @elseif ($day && $byDay->has($day->id))
                <x-ui.alert tone="warning">{{ __('Giriş zaten yapıldı: :t', ['t' => $byDay[$day->id]->checked_in_at->format('d.m.Y H:i')]) }}@if ($multi) ({{ $day->displayLabel($session->days->search(fn ($d) => $d->id === $day->id) + 1) }})@endif</x-ui.alert>
            @elseif ($day)
                <form method="POST" action="{{ route('admin.tickets.lookup.checkin', [$ticket->code, 'gun' => $day->id]) }}">@csrf
                    <x-ui.button type="submit" size="lg" class="w-full">{{ __('Giriş yap') }}@if ($multi) · {{ $day->displayLabel($session->days->search(fn ($d) => $d->id === $day->id) + 1) }}@endif</x-ui.button>
                </form>
            @else
                <x-ui.alert tone="warning">{{ __('Bugün bu oturumun günü değil; aşağıdan gün seçin.') }}</x-ui.alert>
            @endif
        </x-ui.card>

        @if ($multi && $ticket->status !== \App\Enums\TicketStatus::Cancelled)
            <x-admin.section :title="__('Günler')" icon="calendar">
                <ul class="-my-2 divide-y divide-line">
                    @foreach ($session->days as $d)
                        @php($a = $byDay->get($d->id))
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                            <span class="min-w-0"><span class="block text-sm font-medium">{{ $d->displayLabel($loop->iteration) }}@if ($d->isToday()) <x-ui.badge tone="brand">{{ __('Bugün') }}</x-ui.badge>@endif</span>
                                <span class="block text-xs text-muted">{{ $d->whenLabel() }}</span></span>
                            @if ($a)
                                <span class="flex items-center gap-2"><x-ui.badge tone="success">{{ __('Giriş: :h', ['h' => $a->checked_in_at->format('H:i')]) }}</x-ui.badge>
                                    <form method="POST" action="{{ route('admin.tickets.undo', [$ticket, 'gun' => $d->id]) }}">@csrf @method('DELETE')<x-ui.button type="submit" size="sm" variant="ghost">{{ __('Geri al') }}</x-ui.button></form></span>
                            @else
                                <form method="POST" action="{{ route('admin.tickets.lookup.checkin', [$ticket->code, 'gun' => $d->id]) }}">@csrf<x-ui.button type="submit" size="sm" variant="secondary">{{ __('Giriş yap') }}</x-ui.button></form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-admin.section>
        @elseif ($day && $byDay->has($day->id))
            <form method="POST" action="{{ route('admin.tickets.undo', [$ticket, 'gun' => $day->id]) }}">@csrf @method('DELETE')<x-ui.button type="submit" size="sm" variant="ghost">{{ __('Girişi geri al') }}</x-ui.button></form>
        @endif
        <x-ui.button :href="route('admin.sessions.attendance', [$session, 'gun' => $day?->id])" variant="secondary" size="sm">{{ __('Oturum yoklamasına git') }}</x-ui.button>
    </div>
</x-layouts.admin>
