<form method="POST" action="{{ $action }}" class="grid gap-3 sm:grid-cols-4">
    @csrf @if ($method !== 'POST') @method($method) @endif
    <div class="sm:col-span-4"><x-ui.input name="title" :label="__('Paket adı')" :value="$p?->title" required /></div>
    <div class="sm:col-span-4"><x-ui.textarea name="description" :label="__('Açıklama')" rows="2">{{ $p?->description }}</x-ui.textarea></div>
    <x-ui.input name="sessions_count" type="number" :label="__('Görüşme sayısı')" :value="$p?->sessions_count ?? 1" required />
    <x-ui.input name="duration_minutes" type="number" :label="__('Süre (dk)')" :value="$p?->duration_minutes ?? 60" required />
    <x-ui.input name="price" :label="__('Fiyat (₺)')" :value="$p ? number_format($p->price / 100, 2, ',', '.') : ''" inputmode="decimal" required />
    <x-ui.input name="validity_days" type="number" :label="__('Geçerlilik (gün)')" :value="$p?->validity_days ?? 180" required />
    <div class="sm:col-span-2"><x-ui.select name="instructor_id" :label="__('Eğitmen (pay için)')" :value="$p?->instructor_id" :options="$instructors" :placeholder="__('Atanmamış (pay oluşmaz)')" /></div>
    <div class="sm:col-span-4">@include('admin._shares', ['model' => $p])</div>
    <div class="sm:col-span-4"><input type="hidden" name="is_active" value="0"><x-ui.checkbox name="is_active" :checked="$p?->is_active ?? true">{{ __('Satışta') }}</x-ui.checkbox></div>
    <div class="sm:col-span-4"><x-ui.button type="submit" size="sm">{{ $method === 'POST' ? __('Paketi ekle') : __('Kaydet') }}</x-ui.button></div>
</form>
