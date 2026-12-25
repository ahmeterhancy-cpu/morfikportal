{{-- Görüşme şekli (online / yüz yüze + şehir). Yalnız şehri tanımlı paket hakkında gösterilir. Gerekli: $credit --}}
<fieldset class="space-y-2" x-data="{ mode: '{{ $credit->allowsOnline() ? 'online' : 'in_person' }}' }">
    <legend class="mb-2 text-sm font-medium">{{ __('Görüşme şekli') }}</legend>
    <div class="flex flex-wrap gap-2">
        @if ($credit->allowsOnline())<label class="cursor-pointer"><input type="radio" name="mode" value="online" x-model="mode" class="peer sr-only"><span class="block rounded-md border border-line-strong px-3 py-2 text-sm peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand/40">{{ __('Online') }}</span></label>@endif
        <label class="cursor-pointer"><input type="radio" name="mode" value="in_person" x-model="mode" class="peer sr-only"><span class="block rounded-md border border-line-strong px-3 py-2 text-sm peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand/40">{{ __('Yüz yüze') }}</span></label>
    </div>
    <div x-show="mode === 'in_person'" class="max-w-xs"><x-ui.select name="location" :label="__('Şehir')" :options="array_combine($credit->cities(), $credit->cities())" :placeholder="__('Şehir seçin')" x-bind:required="mode === 'in_person'" /></div>
</fieldset>
