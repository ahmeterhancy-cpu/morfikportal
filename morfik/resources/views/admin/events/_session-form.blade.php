<form method="POST" action="{{ $action }}" class="space-y-3">
    @csrf @if ($method !== 'POST') @method($method) @endif
    <div class="grid gap-3 sm:grid-cols-2">
        <x-ui.input name="starts_at" type="datetime-local" :label="__('Başlangıç')" :value="$s?->starts_at?->format('Y-m-d\TH:i')" required />
        <x-ui.input name="ends_at" type="datetime-local" :label="__('Bitiş')" :value="$s?->ends_at?->format('Y-m-d\TH:i')" required />
    </div>
    <div class="grid gap-3 sm:grid-cols-3">
        <x-ui.input name="venue" :label="__('Mekân')" :value="$s?->venue" />
        <x-ui.input name="capacity" type="number" :label="__('Kontenjan (boş = sınırsız)')" :value="$s?->capacity" />
        <x-ui.input name="price" :label="__('Oturum fiyatı ₺ (boş = kurs fiyatı)')" :value="$s?->price !== null ? number_format($s->price / 100, 2, ',', '.') : ''" inputmode="decimal" />
    </div>
    <x-ui.input name="meeting_url" type="url" :label="__('Online toplantı bağlantısı (canlı online etkinlikte; katılımcı başlamadan kısa süre önce panelinde görür)')" :value="$s?->meeting_url" placeholder="https://zoom.us/j/..." />
    <x-ui.checkbox name="waitlist_enabled" :checked="$s?->waitlist_enabled ?? true">{{ __('Bekleme listesi açık') }}</x-ui.checkbox>
    <x-ui.button type="submit" size="sm">{{ $method === 'POST' ? __('Oturum ekle') : __('Kaydet') }}</x-ui.button>
</form>
