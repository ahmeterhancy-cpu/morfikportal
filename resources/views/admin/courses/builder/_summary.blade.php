{{-- Sağ sütun: canlı özet ve yayına hazırlık listesi --}}
<section class="rounded-lg border border-line bg-surface p-4 shadow-card" aria-labelledby="kb-summary">
    <h2 id="kb-summary" class="text-base font-semibold">{{ __('Özet') }}</h2>
    <dl class="mt-2 divide-y divide-line text-sm">
        <div class="flex items-center justify-between gap-3 py-2"><dt class="text-muted">{{ __('Tür') }}</dt><dd class="font-medium" x-text="kindLabel"></dd></div>
        <div class="flex items-center justify-between gap-3 py-2"><dt class="text-muted">{{ __('Fiyat') }}</dt><dd class="font-medium" :class="pricing === 'free' && 'text-success'" x-text="priceLabel"></dd></div>
        <div class="flex items-center justify-between gap-3 py-2" x-show="curriculum"><dt class="text-muted">{{ __('Erişim') }}</dt><dd x-text="accessLabel"></dd></div>
        @if ($exists)
            @if ($course->hasCurriculum())<div class="flex items-center justify-between gap-3 py-2"><dt class="text-muted">{{ __('Ders') }}</dt><dd class="tabular-nums">{{ $lessonCount }}</dd></div>@endif
            @if ($course->hasSessions())<div class="flex items-center justify-between gap-3 py-2"><dt class="text-muted">{{ __('Oturum') }}</dt><dd class="tabular-nums">{{ $sessionCount }}</dd></div>@endif
        @endif
        <div class="flex items-center justify-between gap-3 py-2"><dt class="text-muted">{{ __('Durum') }}</dt>
            <dd><span class="inline-flex items-center rounded-sm px-2 py-0.5 text-xs font-medium" :class="{ 'bg-success-50 text-success': status === 'published', 'bg-warning-50 text-warning': status === 'draft', 'bg-line/60 text-ink': status === 'archived' }" x-text="statusLabel"></span></dd></div>
    </dl>

    <h3 class="mt-4 text-sm font-semibold">{{ __('Yayına hazırlık') }}</h3>
    <ul class="mt-2 space-y-1.5 text-sm">
        <template x-for="item in checklist" :key="item.key">
            <li class="flex items-center gap-2">
                <span class="grid size-5 shrink-0 place-items-center rounded-full text-xs" :class="item.ok ? 'bg-success-50 text-success' : (item.blocking ? 'bg-danger-50 text-danger' : 'bg-paper text-muted')" aria-hidden="true" x-text="item.ok ? '✓' : (item.blocking ? '!' : '•')"></span>
                <button type="submit" form="builder-form" name="goto" :value="item.step" class="min-w-0 truncate text-left hover:text-brand hover:underline disabled:no-underline" :disabled="!courseId" x-text="item.label"></button>
                <span x-show="!item.ok && item.blocking" class="ml-auto shrink-0 text-xs text-danger">{{ __('Gerekli') }}</span>
            </li>
        </template>
    </ul>
</section>
