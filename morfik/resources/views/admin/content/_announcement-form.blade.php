{{-- Duyuru formu (ekle / düzenle) --}}
@php($dtv = fn ($v) => $v ? $v->format('Y-m-d\TH:i') : '')
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-4">@csrf @if ($a->exists) @method('PUT') @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2"><x-ui.input name="title" :label="__('Başlık')" :value="$a->title" maxlength="160" required /></div>
        <div class="sm:col-span-2"><x-ui.textarea name="body" :label="__('Metin')" rows="2" maxlength="1000">{{ $a->body }}</x-ui.textarea></div>
        <x-ui.input name="link_label" :label="__('Bağlantı metni')" :value="$a->link_label" maxlength="60" :placeholder="__('Ayrıntılar')" />
        <x-ui.input name="link_url" :label="__('Bağlantı')" :value="$a->link_url" placeholder="/etkinlikler" />
        <x-ui.select name="placement" :label="__('Nerede')" :value="$a->placement?->value ?? 'bar'" :options="\App\Enums\AnnouncementPlacement::options()" />
        <x-ui.select name="tone" :label="__('Renk')" :value="$a->tone?->value ?? 'brand'" :options="\App\Enums\AnnouncementTone::options()" />
        <x-ui.input name="starts_at" type="datetime-local" :label="__('Başlangıç')" :value="$dtv($a->starts_at)" />
        <x-ui.input name="ends_at" type="datetime-local" :label="__('Bitiş')" :value="$dtv($a->ends_at)" />
    </div>
    <div class="grid gap-4 sm:grid-cols-[auto_1fr] sm:items-start">
        <div class="h-20 w-32 overflow-hidden rounded-md border border-line bg-brand-50">@if ($a->image_path)<img src="{{ upload_url($a->image_path) }}" alt="" class="size-full object-cover">@endif</div>
        <div class="space-y-2">
            <x-ui.label>{{ __('Pencere görseli (isteğe bağlı)') }}</x-ui.label>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="block w-full" aria-label="{{ __('Görsel') }}">
            @if ($a->image_path)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_image" value="1" class="size-5 rounded border-line-strong text-brand"> {{ __('Görseli kaldır') }}</label>@endif
        </div>
    </div>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-4">
            <div class="w-56"><x-ui.switch name="is_active" :checked="$a->exists ? $a->is_active : true">{{ __('Duyuru açık') }}</x-ui.switch></div>
            <div class="w-28"><x-ui.input name="sort_order" type="number" min="0" :label="__('Sıra')" :value="$a->sort_order ?? 0" /></div>
        </div>
        <x-ui.button type="submit">{{ $a->exists ? __('Kaydet') : __('Duyuruyu ekle') }}</x-ui.button>
    </div>
</form>
