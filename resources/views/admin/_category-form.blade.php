<form method="POST" enctype="multipart/form-data" action="{{ $action }}" class="grid gap-3 sm:grid-cols-3">
    @csrf @if ($method !== 'POST') @method($method) @endif
    <div class="sm:col-span-2"><x-ui.input name="name" :label="__('Ad')" :value="$c?->name" required /></div>
    <x-ui.input name="sort_order" type="number" :label="__('Sıra')" :value="$c?->sort_order ?? 0" />
    <div class="sm:col-span-3"><x-ui.textarea name="description" :label="__('Açıklama')" rows="2">{{ $c?->description }}</x-ui.textarea></div>
    <div class="sm:col-span-3 space-y-2"><label class="block text-sm font-medium">{{ __('Görsel (3:2 yatay önerilir, en fazla 5 MB)') }}<input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="mt-1.5 block w-full text-sm"></label>
        @if ($c?->image_path)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_image" value="1" class="size-4 rounded border-line-strong"> {{ __('Mevcut görseli kaldır') }}</label>@endif</div>
    <div class="sm:col-span-3"><x-ui.button type="submit" size="sm">{{ $method === 'POST' ? __('Kategoriyi ekle') : __('Kaydet') }}</x-ui.button></div>
</form>
