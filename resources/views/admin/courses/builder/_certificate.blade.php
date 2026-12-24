{{-- 4 · Sertifika (modül açıkken) --}}
<section class="rounded-lg border border-line bg-surface p-4 shadow-card sm:p-6" aria-labelledby="kb-cert">
    <h2 id="kb-cert" class="text-base font-semibold">{{ __('Sertifika') }}</h2>
    <div class="mt-1 max-w-xl"><x-ui.switch name="certificate_enabled" :checked="$cfg['certOn']" x-model="certOn">{{ $course->hasCurriculum() ? __('Tamamlayana sertifika ver') : __('Katılana sertifika ver') }}</x-ui.switch></div>
    <div x-show="certOn" class="mt-3 grid max-w-xl gap-3 border-t border-line pt-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
        <x-ui.select name="certificate_template_id" :label="__('Sertifika şablonu')" :value="$cfg['templateId']" :options="$templates" :placeholder="__('Varsayılan şablon')" x-model="templateId" />
        <a x-show="templatePreview" :href="templatePreview" target="_blank" rel="noopener" class="inline-flex h-11 items-center justify-center gap-2 rounded-md border border-line-strong bg-surface px-4 text-sm font-medium hover:border-ink"><x-layouts.icon name="eye" class="size-4" />{{ __('Önizle') }}</a>
    </div>
    @error('certificate_template_id')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
</section>
