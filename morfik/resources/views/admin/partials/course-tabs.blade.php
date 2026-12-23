@php($isOnline = $course->type->value === 'online')
<nav class="mb-6 flex gap-1 overflow-x-auto border-b border-line" aria-label="{{ __('Kurs sekmeleri') }}">
    @foreach (array_filter([
        [__('Genel'), route($isOnline ? 'admin.courses.edit' : 'admin.events.edit', $course), 'genel'],
        $isOnline ? [__('Müfredat'), route('admin.curriculum.show', $course), 'mufredat'] : null,
        $isOnline ? [__('Sınavlar'), route('admin.curriculum.quiz.index', $course), 'sinavlar'] : null,
        ! $isOnline ? [__('Oturumlar'), route('admin.events.sessions', $course), 'oturumlar'] : null,
    ]) as [$label, $href, $key])
        <a href="{{ $href }}" @class(['whitespace-nowrap border-b-2 px-4 py-2.5 text-sm', 'border-brand font-medium text-brand' => $tab === $key, 'border-transparent text-muted hover:text-ink' => $tab !== $key])>{{ $label }}</a>
    @endforeach
</nav>
