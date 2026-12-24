{{-- 5 · SEO & Yayın --}}
@php($card = 'rounded-lg border border-line bg-surface p-4 shadow-card sm:p-6')
<section class="{{ $card }} space-y-4" aria-labelledby="kb-seo">
    <h2 id="kb-seo" class="text-base font-semibold">{{ __('Arama motoru') }}</h2>
    <div>
        <div class="mb-1.5 flex items-baseline justify-between gap-3"><x-ui.label for="kb-seo-title" class="!mb-0">{{ __('SEO başlığı') }}</x-ui.label><span class="text-xs tabular-nums" :class="seoTitle.length > 60 ? 'text-warning' : 'text-muted'" x-text="seoTitle.length + ' / 60'"></span></div>
        <input id="kb-seo-title" name="seo_title" type="text" maxlength="200" value="{{ $cfg['seoTitle'] }}" x-model="seoTitle" :placeholder="title" class="{{ $field }} {{ $errors->has('seo_title') ? '!border-danger' : '' }}">
        @error('seo_title')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
    </div>
    <div>
        <div class="mb-1.5 flex items-baseline justify-between gap-3"><x-ui.label for="kb-seo-desc" class="!mb-0">{{ __('SEO açıklaması') }}</x-ui.label><span class="text-xs tabular-nums" :class="seoDesc.length > 160 ? 'text-warning' : 'text-muted'" x-text="seoDesc.length + ' / 160'"></span></div>
        <textarea id="kb-seo-desc" name="seo_description" rows="3" maxlength="300" x-model="seoDesc" :placeholder="summary" class="block w-full rounded-md border border-line-strong bg-surface px-3.5 py-2.5 text-base focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none">{{ $cfg['seoDesc'] }}</textarea>
        @error('seo_description')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
    </div>
    <div>
        <p class="mb-1.5 text-sm font-medium">{{ __('Google önizlemesi') }}</p>
        <div class="min-w-0 rounded-md border border-line bg-paper/50 p-4">
            <p class="truncate text-xs text-muted" x-text="host + publicPath"></p>
            <p class="mt-1 truncate text-lg leading-snug text-brand-700" x-text="(seoTitle || title || '…').slice(0, 70)"></p>
            <p class="mt-1 line-clamp-2 break-words text-sm text-muted" x-text="(seoDesc || summary || '').slice(0, 170)"></p>
        </div>
    </div>
</section>

<section class="{{ $card }} space-y-4" aria-labelledby="kb-publish">
    <h2 id="kb-publish" class="text-base font-semibold">{{ __('Yayın') }}</h2>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-ui.select name="status" :label="__('Durum')" :value="$cfg['status']" :options="\App\Enums\CourseStatus::options()" x-model="status" />
        <x-ui.input name="published_at" type="datetime-local" :label="__('Yayın tarihi')" :value="$course->published_at?->format('Y-m-d\TH:i')" :hint="__('Site saati: :t', ['t' => now()->format('d.m.Y H:i')])" />
        <x-ui.input name="sort_order" type="number" min="0" max="65000" :label="__('Sıralama')" :value="$course->sort_order" placeholder="0" />
    </div>
    <div class="max-w-md border-t border-line"><x-ui.switch name="is_featured" :checked="$course->is_featured">{{ __('Ana sayfada öne çıkar') }}</x-ui.switch></div>
</section>
