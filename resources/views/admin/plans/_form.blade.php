<form method="POST" action="{{ $action }}" class="grid gap-3 sm:grid-cols-3">
    @csrf @if ($method !== 'POST') @method($method) @endif
    <div class="sm:col-span-3"><x-ui.input name="name" :label="__('Plan adı')" :value="$p?->name" required /></div>
    <div class="sm:col-span-3"><x-ui.textarea name="description" :label="__('Açıklama')" rows="2">{{ $p?->description }}</x-ui.textarea></div>
    <x-ui.select name="period" :label="__('Dönem')" :value="$p?->period?->value ?? 'monthly'" :options="\App\Enums\SubscriptionPeriod::options()" />
    <x-ui.input name="price" :label="__('Fiyat (₺)')" :value="$p ? number_format($p->price / 100, 2, ',', '.') : ''" inputmode="decimal" required />
    <x-ui.input name="sort_order" type="number" :label="__('Sıra')" :value="$p?->sort_order ?? 0" />
    <div class="sm:col-span-2"><x-ui.textarea name="features" :label="__('Plan maddeleri (her satıra bir madde)')" rows="4">{{ implode("\n", $p?->features ?? []) }}</x-ui.textarea></div>
    <x-ui.input name="member_discount" type="number" min="0" max="90" :label="__('Üye indirimi (%)')" :value="$p?->member_discount ?? 0" :hint="__('Abonelik süresince mağaza ürünlerinde ve online eğitimlerde uygulanır.')" />
    <div class="sm:col-span-3 flex flex-wrap gap-6"><input type="hidden" name="includes_all_courses" value="0"><x-ui.checkbox name="includes_all_courses" :checked="$p?->includes_all_courses ?? false">{{ __('Tüm online eğitimleri kapsar') }}</x-ui.checkbox><input type="hidden" name="is_active" value="0"><x-ui.checkbox name="is_active" :checked="$p?->is_active ?? true">{{ __('Satışta') }}</x-ui.checkbox></div>
    <fieldset class="sm:col-span-3"><legend class="mb-1 text-sm font-medium">{{ __('Kapsanan eğitimler (tümü kapsanmıyorsa)') }}</legend>
        <div class="grid max-h-48 gap-1 overflow-auto rounded-md border border-line p-2 sm:grid-cols-2">@foreach ($courses as $id => $title)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="courses[]" value="{{ $id }}" @checked($p && $p->courses->contains($id))> {{ $title }}</label>@endforeach</div></fieldset>
    <div class="sm:col-span-3"><x-ui.button type="submit" size="sm">{{ $method === 'POST' ? __('Planı ekle') : __('Kaydet') }}</x-ui.button></div>
</form>
