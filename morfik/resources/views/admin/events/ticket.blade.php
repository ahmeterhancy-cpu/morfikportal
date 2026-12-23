<x-layouts.admin :title="__('Bilet')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <x-ui.card class="max-w-md space-y-3">
        <p class="text-sm text-muted">{{ $ticket->session->course->title }} · {{ tr_date_long($ticket->session->starts_at) }}</p>
        <p class="text-2xl font-semibold">{{ $ticket->user->name }}</p>
        <p class="font-mono text-sm">{{ $ticket->code }}</p>
        @if ($ticket->status === \App\Enums\TicketStatus::Cancelled)<x-ui.alert tone="danger">{{ __('Bu bilet iptal edilmiş.') }}</x-ui.alert>
        @elseif ($ticket->attendance)<x-ui.alert tone="warning">{{ __('Giriş zaten yapıldı: :t', ['t' => $ticket->attendance->checked_in_at->format('d.m.Y H:i')]) }}</x-ui.alert>
        @else<form method="POST" action="{{ route('admin.tickets.lookup.checkin', $ticket->code) }}">@csrf<x-ui.button type="submit" size="lg" class="w-full">{{ __('Giriş yap') }}</x-ui.button></form>@endif
    </x-ui.card>
</x-layouts.admin>
