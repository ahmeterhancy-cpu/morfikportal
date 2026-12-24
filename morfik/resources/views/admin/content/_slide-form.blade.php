{{-- Hero slaytı formu (ekle / düzenle) --}}
@php($dtv = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->timezone(config('app.timezone'))->format('Y-m-d\TH:i') : '')
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-4">@csrf @if ($method !== 'POST') @method($method) @else <input type="hidden" name="_slide" value="new"> @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <x-ui.input name="eyebrow" :label="__('Üst etiket')" :value="$slide['eyebrow'] ?? ''" maxlength="80" />
        <x-ui.input name="title" :label="__('Başlık')" :value="$slide['title'] ?? ''" maxlength="160" required />
        <div class="sm:col-span-2"><x-ui.textarea name="text" :label="__('Metin')" rows="2" maxlength="400">{{ $slide['text'] ?? '' }}</x-ui.textarea></div>
        <x-ui.input name="cta_label" :label="__('Düğme metni')" :value="$slide['cta_label'] ?? ''" maxlength="60" />
        <x-ui.input name="cta_url" :label="__('Düğme bağlantısı')" :value="$slide['cta_url'] ?? ''" placeholder="/egitimler" />
    </div>
    <div class="grid gap-4 sm:grid-cols-[auto_1fr] sm:items-start">
        <div class="h-24 w-40 overflow-hidden rounded-md border border-line bg-brand-50">@if (! empty($slide['image']))<img src="{{ upload_url($slide['image']) }}" alt="" class="size-full object-cover">@endif</div>
        <div class="space-y-3">
            <div><x-ui.label>{{ __('Görsel (JPG/PNG/WEBP, en çok 5 MB)') }}</x-ui.label><input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="block w-full" aria-label="{{ __('Görsel') }}"></div>
            @if (! empty($slide['image']))<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_image" value="1" class="size-5 rounded border-line-strong text-brand"> {{ __('Görseli kaldır') }}</label>@endif
            <x-ui.input name="image_alt" :label="__('Görsel açıklaması (erişilebilirlik)')" :value="$slide['image_alt'] ?? ''" maxlength="200" />
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.input name="starts_at" type="datetime-local" :label="__('Başlangıç')" :value="$dtv($slide['starts_at'] ?? null)" />
        <x-ui.input name="ends_at" type="datetime-local" :label="__('Bitiş')" :value="$dtv($slide['ends_at'] ?? null)" />
        <x-ui.select name="feature" :label="__('Görünürlük')" :value="$slide['feature'] ?? ''" :options="['' => __('Her zaman'), 'appointments' => __('Danışmanlık açıkken'), 'shop' => __('Mağaza açıkken'), 'membership_page' => __('Üyelik açıkken'), 'certificates' => __('Sertifika açıkken'), 'event_capacity' => __('Kontenjan açıkken'), 'blog' => __('Blog açıkken')]" />
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="w-56"><x-ui.switch name="active" :checked="$slide['active'] ?? true">{{ __('Slayt açık') }}</x-ui.switch></div>
        <x-ui.button type="submit">{{ $method === 'POST' ? __('Slaytı ekle') : __('Slaytı kaydet') }}</x-ui.button>
    </div>
</form>
