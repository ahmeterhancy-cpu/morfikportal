@php($s = fn (string $k, $d = '') => setting($k, $d))
<x-layouts.admin :title="__('Ayarlar')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-4xl space-y-6">@csrf @method('PUT')
        <x-ui.card class="space-y-4"><h2 class="text-lg">{{ __('Site ve şirket') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2"><x-ui.input name="site[name]" :label="__('Site adı')" :value="$s('site.name')" required /><x-ui.input name="site[tagline]" :label="__('Slogan')" :value="$s('site.tagline')" />
                <div class="sm:col-span-2"><x-ui.input name="company[title]" :label="__('Yasal unvan (faturada ve sözleşmelerde)')" :value="$s('company.title')" required /></div>
                <x-ui.input name="company[tax_office]" :label="__('Vergi dairesi')" :value="$s('company.tax_office')" /><x-ui.input name="company[tax_number]" :label="__('Vergi no')" :value="$s('company.tax_number')" /></div></x-ui.card>
        <x-ui.card class="space-y-4"><h2 class="text-lg">{{ __('İletişim ve sosyal medya') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2"><x-ui.input name="contact[phone]" :label="__('Telefon')" :value="$s('contact.phone')" /><x-ui.input name="contact[email]" type="email" :label="__('E-posta')" :value="$s('contact.email')" /><x-ui.input name="contact[whatsapp]" :label="__('WhatsApp numarası (905xx…)')" :value="$s('contact.whatsapp')" /><div></div>
                <div class="sm:col-span-2"><x-ui.textarea name="contact[address]" :label="__('Adres')" rows="2">{{ $s('contact.address') }}</x-ui.textarea></div>
                @foreach (['instagram' => 'Instagram', 'youtube' => 'YouTube', 'x' => 'X', 'facebook' => 'Facebook'] as $k => $label)<x-ui.input :name="'social['.$k.']'" type="url" :label="$label" :value="$s('social.'.$k)" />@endforeach</div></x-ui.card>
        <x-ui.card class="space-y-4"><h2 class="text-lg">{{ __('Ödeme') }}</h2>
            <div class="flex flex-wrap gap-6"><input type="hidden" name="payment_card_enabled" value="0"><x-ui.checkbox name="payment_card_enabled" :checked="$s('payment.card_enabled', true)">{{ __('Kart ile ödeme açık') }}</x-ui.checkbox><input type="hidden" name="payment_bank_transfer_enabled" value="0"><x-ui.checkbox name="payment_bank_transfer_enabled" :checked="$s('payment.bank_transfer_enabled', true)">{{ __('Havale/EFT açık') }}</x-ui.checkbox></div>
            <div class="w-48"><x-ui.input name="payment[bank_transfer_expiry_days]" type="number" :label="__('Havale bekleme süresi (gün)')" :value="$s('payment.bank_transfer_expiry_days', 3)" /></div>
            <p class="text-sm font-medium">{{ __('Banka hesapları') }}</p>
            @foreach ($accounts as $i => $a)<div class="grid gap-3 sm:grid-cols-3"><x-ui.input :name="'bank['.$i.'][bank]'" :label="__('Banka')" :value="$a['bank'] ?? ''" /><x-ui.input :name="'bank['.$i.'][holder]'" :label="__('Hesap sahibi')" :value="$a['holder'] ?? ''" /><x-ui.input :name="'bank['.$i.'][iban]'" :label="__('IBAN')" :value="$a['iban'] ?? ''" /></div>@endforeach
            <p class="text-xs text-muted">{{ __('Tiko, Zoom, WhatsApp ve video anahtarları güvenlik için buraya değil, sunucudaki .env dosyasına yazılır.') }}</p></x-ui.card>
        <x-ui.card class="space-y-4"><h2 class="text-lg">{{ __('Randevu kuralları') }}</h2>
            <div class="grid gap-4 sm:grid-cols-4"><x-ui.input name="appointments[cancel_hours]" type="number" :label="__('İptal süresi (saat)')" :value="$s('appointments.cancel_hours', 24)" /><x-ui.input name="appointments[reminder_hours]" type="number" :label="__('Hatırlatma (saat önce)')" :value="$s('appointments.reminder_hours', 24)" /><x-ui.input name="appointments[link_visible_minutes]" type="number" :label="__('Bağlantı görünme (dk önce)')" :value="$s('appointments.link_visible_minutes', 15)" /><x-ui.input name="appointments[min_lead_hours]" type="number" :label="__('En geç randevu (saat önce)')" :value="$s('appointments.min_lead_hours', 12)" /></div>
            <x-ui.input name="appointments[default_meeting_url]" type="url" :label="__('Varsayılan görüşme bağlantısı (Zoom yoksa)')" :value="$s('appointments.default_meeting_url')" /></x-ui.card>
        <x-ui.card class="space-y-4"><h2 class="text-lg">{{ __('Analitik') }}</h2><p class="text-sm text-muted">{{ __('Yalnız çerez onayı veren ziyaretçilerde yüklenir.') }}</p>
            <div class="grid gap-4 sm:grid-cols-2"><x-ui.input name="analytics[ga4_id]" :label="__('GA4 ölçüm kimliği (G-XXXX)')" :value="$s('analytics.ga4_id')" /><x-ui.input name="analytics[meta_pixel_id]" :label="__('Meta Pixel kimliği')" :value="$s('analytics.meta_pixel_id')" /></div></x-ui.card>
        <x-ui.card class="space-y-3"><h2 class="text-lg">{{ __('Modüller') }}</h2><p class="text-sm text-muted">{{ __('Kapatılan modülün sayfaları 404 verir, menü ve bağlantıları kalkar; veri silinmez.') }}</p>
            @foreach (['certificates' => __('Sertifika'), 'appointments' => __('Danışmanlık randevuları'), 'event_capacity' => __('Etkinlik kontenjanı ve bekleme listesi'), 'membership_page' => __('Üyelik (abonelik) sayfası')] as $k => $label)<input type="hidden" name="features_{{ $k }}" value="0"><x-ui.checkbox :name="'features_'.$k" :checked="feature($k)">{{ $label }}</x-ui.checkbox>@endforeach</x-ui.card>
        <x-ui.button type="submit" size="lg">{{ __('Ayarları kaydet') }}</x-ui.button>
    </form>
</x-layouts.admin>
