@if ($preview ?? false)
    <x-ui.alert tone="warning" class="mb-6 flex flex-wrap items-center justify-between gap-2">
        <span><strong>{{ __('Taslak önizleme') }}</strong> · {{ $course->isScheduled() ? __('Yayın tarihi: :d', ['d' => $course->published_at->format('d.m.Y H:i')]) : $course->status->label() }} · {{ __('Ziyaretçiler bu sayfayı göremez.') }}</span>
        @can('update', $course)<a href="{{ $course->builderUrl() }}" class="font-medium underline">{{ __('Kurs Oluşturucu’ya dön') }}</a>@endcan
    </x-ui.alert>
@endif
