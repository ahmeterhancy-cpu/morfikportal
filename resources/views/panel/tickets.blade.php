<x-layouts.panel :title="__('Biletlerim')">
    <h1 class="text-3xl">{{ __('Biletlerim') }}</h1>
    @if (session('status'))<x-ui.alert tone="success" class="mt-4">{{ session('status') }}</x-ui.alert>@endif
    <div class="mt-6 space-y-4">
        @forelse ($tickets as $t)
            <x-ui.card class="flex flex-col gap-4 sm:flex-row sm:items-center">
                @php($online = $t->session->isOnline())
                @if ($online)
                    <div class="grid size-36 shrink-0 place-items-center rounded-md bg-brand-50 text-center text-sm font-medium text-brand">{{ __('Canlı online') }}</div>
                @else
                    <img src="{{ url('/panel/biletlerim/'.$t->id.'/qr.svg') }}" alt="{{ __('Bilet QR kodu') }}" class="size-36 shrink-0 rounded-md border border-line p-1">
                @endif
                <div class="min-w-0 flex-1 space-y-1">
                    <h2 class="text-lg">{{ $t->session->course->title }}</h2>
                    <p class="text-sm text-muted">{{ tr_date_long($t->session->starts_at, $t->session->ends_at) }} · {{ $t->session->starts_at->format('H:i') }}@if ($t->session->placeLabel()) · {{ $t->session->placeLabel() }}@endif</p>
                    @if ($t->session->isMultiDay())
                        @php($seen = $t->attendances->pluck('event_session_day_id'))
                        <ul class="space-y-0.5 border-l-2 border-brand-100 pl-3 text-sm">
                            @foreach ($t->session->days as $d)
                                <li class="flex flex-wrap items-center gap-x-2"><span class="font-medium">{{ $d->displayLabel($loop->iteration) }}</span><span class="text-muted">{{ $d->starts_at->format('H:i') }}–{{ $d->ends_at->format('H:i') }}</span>@if ($seen->contains($d->id))<x-ui.badge tone="success">{{ __('Katıldınız') }}</x-ui.badge>@endif</li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($online && $t->status->value !== 'cancelled')
                        @if ($t->session->linkVisible())<div class="pt-1"><x-ui.button :href="$t->session->meeting_url" target="_blank" rel="noopener" size="sm">{{ __('Eğitime katıl') }}</x-ui.button></div>
                        @elseif ($t->session->ends_at->isFuture())<p class="text-sm text-muted">{{ __('Katılım bağlantısı başlamadan :n dk önce burada görünür.', ['n' => setting('appointments.link_visible_minutes', 15)]) }}</p>@endif
                    @endif
                    <p class="font-mono text-xs text-muted">{{ $t->code }}</p>
                    <div class="flex flex-wrap items-center gap-2 pt-1"><x-ui.badge :tone="$t->status->value === 'used' ? 'success' : 'brand'">{{ $t->status->label() }}</x-ui.badge><a href="{{ url('/panel/biletlerim/'.$t->id.'/takvim.ics') }}" class="text-sm text-brand underline">{{ __('Takvime ekle') }}</a></div>
                </div>
            </x-ui.card>
        @empty
            <x-ui.empty :title="__('Henüz biletiniz yok')" :text="__('Satın aldığınız etkinlik biletleri burada görünür.')"><x-ui.button :href="url('/etkinlikler')">{{ __('Etkinlikleri gör') }}</x-ui.button></x-ui.empty>
        @endforelse
        @if ($waitlist->isNotEmpty())
            <h2 class="pt-4 text-xl">{{ __('Bekleme listem') }}</h2>
            @foreach ($waitlist as $w)
                <x-ui.card class="flex flex-wrap items-center justify-between gap-3"><div><p class="font-medium">{{ $w->session->course->title }}</p><p class="text-sm text-muted">{{ tr_date_long($w->session->starts_at) }}</p></div>
                    <div class="flex items-center gap-2">@if ($w->status->value === 'offered')<x-ui.badge tone="accent">{{ __('Yer açıldı! :t\'e kadar satın alın', ['t' => $w->expires_at->format('d.m H:i')]) }}</x-ui.badge><x-ui.button :href="url('/etkinlikler/'.$w->session->course->slug)" size="sm">{{ __('Satın al') }}</x-ui.button>@else<x-ui.badge>{{ __('Sırada') }}</x-ui.badge>@endif
                        <form method="POST" action="{{ url('/etkinlikler/oturum/'.$w->course_session_id.'/bekleme-listesi') }}">@csrf @method('DELETE')<button class="text-sm text-muted hover:text-danger">{{ __('Çık') }}</button></form></div></x-ui.card>
            @endforeach
        @endif
    </div>
</x-layouts.panel>
