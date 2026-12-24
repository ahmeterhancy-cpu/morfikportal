{{-- Kursun ayrı yönetim sayfaları (müfredat, sınavlar, oturumlar). Genel bilgiler Kurs Oluşturucu'da. --}}
<nav class="mb-6 flex gap-1 overflow-x-auto border-b border-line" aria-label="{{ __('Kurs sekmeleri') }}">
    @foreach (array_filter([
        [__('Kurs Oluşturucu'), $course->builderUrl(), 'genel'],
        $course->hasCurriculum() ? [__('Müfredat'), route('admin.curriculum.show', $course), 'mufredat'] : null,
        $course->hasCurriculum() ? [__('Sınavlar'), route('admin.curriculum.quiz.index', $course), 'sinavlar'] : null,
        $course->hasSessions() ? [__('Oturumlar'), route('admin.events.sessions', $course), 'oturumlar'] : null,
    ]) as [$label, $href, $key])
        <a href="{{ $href }}" @class(['whitespace-nowrap border-b-2 px-4 py-2.5 text-sm', 'border-brand font-medium text-brand' => $tab === $key, 'border-transparent text-muted hover:text-ink' => $tab !== $key])>{{ $label }}</a>
    @endforeach
</nav>
