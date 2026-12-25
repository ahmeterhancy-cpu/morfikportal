{{-- Eğitimle gelen birebir görüşme hakları (izleme sayfası). Gerekli: $meetingCredits --}}
@foreach ($meetingCredits as $mc)
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-line bg-surface px-4 py-3">
        <p class="min-w-0 text-sm"><span class="font-medium">{{ __('Birebir görüşme') }}</span>
            <span class="text-muted">· {{ __(':r / :t hak kaldı', ['r' => $mc->remaining, 't' => $mc->total]) }} · {{ __(':m dk', ['m' => $mc->durationMinutes()]) }}@if ($mc->expires_at) · {{ __(':d tarihine kadar', ['d' => tr_date($mc->expires_at)]) }}@endif</span></p>
        @if ($mc->isUsable())
            <x-ui.button :href="url('/panel/randevularim?kredi='.$mc->id).'#yeni-randevu'" size="sm">{{ __('Randevu al') }}</x-ui.button>
        @else
            <x-ui.badge>{{ $mc->expires_at?->isPast() ? __('Süresi doldu') : __('Tamamlandı') }}</x-ui.badge>
        @endif
    </div>
@endforeach
