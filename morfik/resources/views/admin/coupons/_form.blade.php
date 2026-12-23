<form method="POST" action="{{ $action }}" class="grid gap-3 sm:grid-cols-3">
    @csrf @if ($method !== 'POST') @method($method) @endif
    <x-ui.input name="code" :label="__('Kod')" :value="$c?->code" required />
    <x-ui.select name="type" :label="__('Tür')" :value="$c?->type?->value ?? 'percent'" :options="\App\Enums\CouponType::options()" />
    <x-ui.input name="value" :label="__('Değer (% veya ₺)')" :value="$c ? ($c->type === \App\Enums\CouponType::Percent ? $c->value : number_format($c->value / 100, 2, ',', '.')) : ''" required />
    <x-ui.select name="scope" :label="__('Kapsam')" :value="$c?->scope?->value ?? 'all'" :options="\App\Enums\CouponScope::options()" />
    <x-ui.input name="min_amount" :label="__('Min. tutar (₺)')" :value="$c && $c->min_amount ? number_format($c->min_amount / 100, 2, ',', '.') : ''" />
    <div></div>
    <x-ui.input name="max_uses" type="number" :label="__('Toplam kullanım limiti')" :value="$c?->max_uses" />
    <x-ui.input name="max_uses_per_user" type="number" :label="__('Kişi başı limit')" :value="$c?->max_uses_per_user" />
    <div></div>
    <x-ui.input name="starts_at" type="datetime-local" :label="__('Başlangıç')" :value="$c?->starts_at?->format('Y-m-d\TH:i')" />
    <x-ui.input name="expires_at" type="datetime-local" :label="__('Bitiş')" :value="$c?->expires_at?->format('Y-m-d\TH:i')" />
    <div></div>
    <fieldset class="sm:col-span-3"><legend class="mb-1 text-sm font-medium">{{ __('Kapsam seçimi (kurs/kategori kapsamında)') }}</legend>
        <div class="grid max-h-40 gap-1 overflow-auto rounded-md border border-line p-2 sm:grid-cols-2">
            @foreach ($courses as $id => $t)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="scope_ids[]" value="{{ $id }}" @checked($c && $c->scope->value === 'course' && in_array($id, $c->scope_ids ?? []))> {{ __('Kurs') }}: {{ $t }}</label>@endforeach
            @foreach ($categories as $id => $t)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="scope_ids[]" value="{{ $id }}" @checked($c && $c->scope->value === 'category' && in_array($id, $c->scope_ids ?? []))> {{ __('Kategori') }}: {{ $t }}</label>@endforeach
        </div><p class="mt-1 text-xs text-muted">{{ __('Kapsam "Seçili kurslar" ise yalnız kurs kutuları, "Seçili kategoriler" ise yalnız kategori kutuları işaretlenmelidir.') }}</p></fieldset>
    <div class="sm:col-span-3"><input type="hidden" name="is_active" value="0"><x-ui.checkbox name="is_active" :checked="$c?->is_active ?? true">{{ __('Aktif') }}</x-ui.checkbox></div>
    <div class="sm:col-span-3"><x-ui.button type="submit" size="sm">{{ $method === 'POST' ? __('Kuponu ekle') : __('Kaydet') }}</x-ui.button></div>
</form>
