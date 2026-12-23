{{-- Kurs/etkinlik sayfası: SSS akordeonu --}}
@if ($course->faq)
    <h2 class="mt-12 text-2xl">{{ __('Sık sorulan sorular') }}</h2>
    <div class="mt-3 border-t border-line">
        @foreach ($course->faq as $item)
            <x-ui.accordion :title="$item['q'] ?? ''"><p class="whitespace-pre-line">{{ $item['a'] ?? '' }}</p></x-ui.accordion>
        @endforeach
    </div>
@endif
