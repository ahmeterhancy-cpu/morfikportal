{{-- Kurs/etkinlik sayfası: SSS akordeonu. Kursun kendi SSS'si yoksa Yönetim › SSS'de "kurs sayfalarında göster" işaretli genel sorular. --}}
@php($faqItems = $course->faq ? collect($course->faq)->map(fn ($i) => ['q' => $i['q'] ?? '', 'a' => $i['a'] ?? '']) : \App\Models\Faq::published()->where('show_on_courses', true)->limit(6)->get()->map(fn ($f) => ['q' => $f->question, 'a' => $f->answer]))
@if ($faqItems->isNotEmpty())
    <h2 class="mt-12 text-2xl">{{ __('Sık sorulan sorular') }}</h2>
    <div class="mt-3 border-t border-line">
        @foreach ($faqItems as $item)
            <x-ui.accordion :title="$item['q']"><p class="whitespace-pre-line">{{ $item['a'] }}</p></x-ui.accordion>
        @endforeach
    </div>
@endif
