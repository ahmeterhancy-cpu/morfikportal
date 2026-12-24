{{-- 1. adım sağ sütun: kapak görseli ve tanıtım videosu (builder-form içinde) --}}
<section class="rounded-lg border border-line bg-surface p-4 shadow-card" aria-labelledby="kb-media">
    <h2 id="kb-media" class="text-base font-semibold">{{ __('Medya') }}</h2>
    <div class="mt-3 aspect-[16/10] overflow-hidden rounded-md border border-line bg-brand-50">
        <img x-show="cover" x-cloak :src="cover" alt="{{ __('Kapak önizleme') }}" class="size-full object-cover">
        <div x-show="!cover" class="grid size-full place-items-center text-sm text-muted">{{ __('Kapak görseli yok') }}</div>
    </div>
    <div class="mt-3 flex flex-wrap items-center gap-2">
        <label class="relative inline-flex h-9 cursor-pointer items-center rounded-md border border-line-strong bg-surface px-3 text-sm font-medium hover:border-ink focus-within:ring-2 focus-within:ring-brand/30">
            <span x-text="cover ? @js(__('Değiştir')) : @js(__('Görsel yükle'))">{{ __('Görsel yükle') }}</span>
            <input type="file" name="cover" x-ref="coverInput" accept="image/jpeg,image/png,image/webp" class="absolute inset-0 size-full cursor-pointer opacity-0" x-on:change="pickCover($event)" aria-label="{{ __('Kapak görseli') }}">
        </label>
        <button type="button" x-show="cover" x-cloak x-on:click="removeCover()" class="h-9 px-2 text-sm text-muted hover:text-danger">{{ __('Kaldır') }}</button>
        <input type="hidden" name="remove_cover" value="0" x-ref="removeCover">
    </div>
    @error('cover')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
    <div class="mt-4">
        <x-ui.input name="intro_video_url" type="url" :label="__('Tanıtım videosu')" :value="$course->intro_video_url" placeholder="https://youtube.com/watch?v=…" />
    </div>
</section>
