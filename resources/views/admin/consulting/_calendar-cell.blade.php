{{-- Takvim hücresi: $cell (type: appointment|free|busy|past|closed), $day, $time --}}
@if ($cell['type'] === 'appointment')
    @foreach ($cell['items'] as $a)
        <a href="{{ route('admin.consulting.calendar', array_filter(['tarih' => request('tarih', $day->format('Y-m-d')), 'gorunum' => request('gorunum'), 'egitmen' => request('egitmen'), 'randevu' => $a->id])) }}#randevu"
           @class(['mb-1 block rounded-md border-l-4 px-2 py-1 text-xs leading-snug hover:shadow-card', $tones[$a->status->value] ?? $tones['scheduled'], 'ring-2 ring-brand' => $selected?->id === $a->id])>
            <span class="block truncate font-medium text-ink">{{ $a->user?->name }}</span>
            <span class="block truncate text-muted">{{ $a->starts_at->format('H:i') }}–{{ $a->ends_at->format('H:i') }} · {{ $a->mode === 'in_person' ? __('Yüz yüze') : __('Online') }}@unless ($instructor) · {{ $a->instructor?->name }}@endunless</span>
        </a>
    @endforeach
@elseif ($cell['type'] === 'free')
    @if ($canCreate)
        <button type="button" x-data x-on:click="$dispatch('open-modal-elle-randevu', { date: '{{ $day->format('Y-m-d') }}', time: '{{ $time }}' })"
                class="block h-full min-h-11 w-full rounded-md border border-dashed border-line-strong text-xs text-muted hover:border-brand hover:text-brand" aria-label="{{ __(':d :t için randevu ekle', ['d' => tr_date($day), 't' => $time]) }}">{{ __('Boş') }}</button>
    @else
        <span class="block rounded-md border border-dashed border-line-strong px-2 py-1 text-xs text-muted">{{ __('Boş') }}</span>
    @endif
@elseif ($cell['type'] === 'busy')
    <span class="block px-1 py-1 text-xs text-muted">{{ __('Dolu') }}</span>
@elseif ($cell['type'] === 'past')
    <span class="sr-only">{{ __('Geçmiş') }}</span>
@endif
