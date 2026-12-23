@php($s = fn (string $k, $d = '') => setting($k, $d))
@php($tl = fn ($k) => $k ? number_format($k / 100, 2, ',', '.') : '')
@php($sections = [
    'site' => [__('Site ve şirket'), 'building'],
    'iletisim' => [__('İletişim'), 'phone'],
    'odeme' => [__('Ödeme'), 'card'],
    'kargo' => [__('Kargo'), 'truck'],
    'paylar' => [__('Satış payları'), 'wallet'],
    'randevu' => [__('Randevu'), 'clock'],
    'whatsapp' => [__('WhatsApp'), 'whatsapp'],
    'analitik' => [__('Analitik'), 'chart'],
    'moduller' => [__('Modüller'), 'toggle'],
])
<x-layouts.admin :title="__('Ayarlar')" :subtitle="__('Site bilgileri, ödeme, kargo ve modüller')">
    <x-slot:actions><x-ui.button type="submit" form="ayarlar-form" size="sm">{{ __('Kaydet') }}</x-ui.button></x-slot:actions>

    @if (session('status'))<x-ui.alert tone="success" class="mb-6">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>@endif

    <nav aria-label="{{ __('Ayar bölümleri') }}" class="sticky top-16 z-20 -mx-4 mb-8 border-b border-line bg-paper/95 px-4 backdrop-blur lg:-mx-8 lg:px-8">
        <ul class="-mb-px flex gap-1 overflow-x-auto py-2 [scrollbar-width:none]">
            @foreach ($sections as $id => [$label, $icon])
                <li class="shrink-0"><a href="#{{ $id }}" class="inline-flex h-8 items-center gap-1.5 rounded-md px-2.5 text-sm text-muted hover:bg-surface hover:text-ink"><x-layouts.icon :name="$icon" class="size-4" />{{ $label }}</a></li>
            @endforeach
        </ul>
    </nav>

    <form id="ayarlar-form" method="POST" action="{{ route('admin.settings.update') }}">@csrf @method('PUT')

        <x-admin.section id="site" icon="building" :title="__('Site ve şirket')" :description="__('Yasal unvan ve vergi bilgileri fatura, sözleşme ve yasal metinlerde kullanılır.')">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="site[name]" :label="__('Site adı')" :value="$s('site.name')" required />
                <x-ui.input name="site[tagline]" :label="__('Slogan')" :value="$s('site.tagline')" />
                <div class="sm:col-span-2"><x-ui.input name="company[title]" :label="__('Yasal unvan')" :value="$s('company.title')" required /></div>
                <x-ui.input name="company[tax_office]" :label="__('Vergi dairesi')" :value="$s('company.tax_office')" />
                <x-ui.input name="company[tax_number]" :label="__('Vergi no')" :value="$s('company.tax_number')" />
            </div>
        </x-admin.section>

        <x-admin.section id="iletisim" icon="phone" :title="__('İletişim ve sosyal medya')" :description="__('Site altbilgisinde, iletişim sayfasında ve bildirimlerde görünür. Boş bırakılan sosyal hesap gösterilmez.')">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="contact[phone]" type="tel" :label="__('Telefon')" :value="$s('contact.phone')" />
                <x-ui.input name="contact[email]" type="email" :label="__('E-posta')" :value="$s('contact.email')" />
                <x-ui.input name="contact[whatsapp]" type="tel" :label="__('WhatsApp numarası')" :hint="__('Ülke koduyla, boşluksuz: 905xx…')" :value="$s('contact.whatsapp')" />
                <div class="sm:col-span-2"><x-ui.textarea name="contact[address]" :label="__('Adres')" rows="2">{{ $s('contact.address') }}</x-ui.textarea></div>
            </div>
            <div class="mt-6 border-t border-line pt-5">
                <p class="mb-3 text-sm font-medium">{{ __('Sosyal medya') }}</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach (['instagram' => 'Instagram', 'youtube' => 'YouTube', 'x' => 'X', 'facebook' => 'Facebook'] as $k => $label)
                        <x-ui.input :name="'social['.$k.']'" type="url" :label="$label" :value="$s('social.'.$k)" placeholder="https://" />
                    @endforeach
                </div>
            </div>
        </x-admin.section>

        <x-admin.section id="odeme" icon="card" :title="__('Ödeme')" :description="__('Tiko, Zoom, WhatsApp ve video anahtarları güvenlik için buraya değil, sunucudaki .env dosyasına yazılır.')">
            <div class="divide-y divide-line">
                <x-ui.switch name="payment_card_enabled" :checked="$s('payment.card_enabled', true)" :description="__('Tiko ile kredi/banka kartı ödemesi.')">{{ __('Kart ile ödeme') }}</x-ui.switch>
                <x-ui.switch name="payment_bank_transfer_enabled" :checked="$s('payment.bank_transfer_enabled', true)" :description="__('Sipariş, havale yönetimden onaylanınca tamamlanır.')">{{ __('Havale / EFT') }}</x-ui.switch>
            </div>
            <div class="mt-4 max-w-56"><x-ui.input name="payment[bank_transfer_expiry_days]" type="number" min="1" :label="__('Havale bekleme süresi (gün)')" :value="$s('payment.bank_transfer_expiry_days', 3)" /></div>

            <div class="mt-6 border-t border-line pt-5">
                <p class="text-sm font-medium">{{ __('Banka hesapları') }}</p>
                <p class="mt-0.5 text-sm text-muted">{{ __('Havale seçen müşteriye gösterilir. Boş satırlar gizlenir.') }}</p>
                <div class="mt-4 space-y-3">
                    @foreach ($accounts as $i => $a)
                        <div class="rounded-md border border-line bg-paper/60 p-4">
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Hesap :n', ['n' => $loop->iteration]) }}</p>
                            <div class="grid gap-3 sm:grid-cols-[1fr_1fr_1.4fr]">
                                <x-ui.input :name="'bank['.$i.'][bank]'" :label="__('Banka')" :value="$a['bank'] ?? ''" />
                                <x-ui.input :name="'bank['.$i.'][holder]'" :label="__('Hesap sahibi')" :value="$a['holder'] ?? ''" />
                                <x-ui.input :name="'bank['.$i.'][iban]'" :label="__('IBAN')" :value="$a['iban'] ?? ''" placeholder="TR" class="font-mono tracking-wide" />
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-admin.section>

        <x-admin.section id="kargo" icon="truck" :title="__('Kargo')" :description="__('Fiziksel ürünlerde her siparişe bölgeye göre sabit ücret eklenir. Kupon sonrası ürün tutarı eşiği geçerse kargo ücretsizdir; eşik boşsa ücretsiz kargo olmaz.')">
            <div class="space-y-4">
                @foreach (\App\Services\Shop\Shipping::regions() as $r => $label)
                    <div @class(['grid gap-3 sm:grid-cols-[8rem_1fr_1fr] sm:items-end', 'border-t border-line pt-4' => ! $loop->first])>
                        <p class="font-medium sm:pb-2.5">{{ $label }}</p>
                        <x-ui.input :name="'shipping['.$r.'][fee]'" :label="__('Kargo ücreti (₺)')" :value="$tl(setting('shipping.'.$r.'.fee'))" inputmode="decimal" />
                        <x-ui.input :name="'shipping['.$r.'][free_over]'" :label="__('Ücretsiz kargo eşiği (₺)')" :value="$tl(setting('shipping.'.$r.'.free_over'))" inputmode="decimal" />
                    </div>
                @endforeach
            </div>
        </x-admin.section>

        <x-admin.section id="paylar" icon="wallet" :title="__('Satış payları')" :description="__('Ödenen tutar (kupon düşülmüş) bu oranlarla bölünür; toplam 100 olmalı. Kurs, etkinlik ve paketlerde ayrı oran verilebilir. Abonelikte eğitmen payı havuza girer, tamamlanan derse göre dağıtılır.')">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-ui.input name="commission[system_pct]" type="number" min="0" max="100" :label="__('Sistem payı (%)')" :value="$s('commission.system_pct', 15)" required />
                <x-ui.input name="commission[manager_pct]" type="number" min="0" max="100" :label="__('Yönetici payı (%)')" :value="$s('commission.manager_pct', 15)" required />
                <x-ui.input name="commission[instructor_pct]" type="number" min="0" max="100" :label="__('Eğitmen payı (%)')" :value="$s('commission.instructor_pct', 70)" required />
            </div>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <x-ui.select name="commission[manager_user_id]" :label="__('Yönetici payı hangi hesaba gider?')" :value="$s('commission.manager_user_id')" :options="$managers" :placeholder="__('Seçin')" />
                <x-ui.input name="commission[hold_days]" type="number" min="0" max="90" :label="__('İade süresi (gün)')" :hint="__('Bu süre dolunca pay ödenebilir olur.')" :value="$s('commission.hold_days', 14)" required />
            </div>
        </x-admin.section>

        <x-admin.section id="randevu" icon="clock" :title="__('Randevu kuralları')" :description="__('Danışmanlık randevularında iptal, hatırlatma ve görüşme bağlantısı zamanlamaları.')">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="appointments[cancel_hours]" type="number" min="0" :label="__('İptal süresi (saat)')" :value="$s('appointments.cancel_hours', 24)" />
                <x-ui.input name="appointments[reminder_hours]" type="number" min="0" :label="__('Hatırlatma (saat önce)')" :value="$s('appointments.reminder_hours', 24)" />
                <x-ui.input name="appointments[link_visible_minutes]" type="number" min="0" :label="__('Bağlantı görünme (dk önce)')" :value="$s('appointments.link_visible_minutes', 15)" />
                <x-ui.input name="appointments[min_lead_hours]" type="number" min="0" :label="__('En geç randevu (saat önce)')" :value="$s('appointments.min_lead_hours', 12)" />
                <div class="sm:col-span-2"><x-ui.input name="appointments[default_meeting_url]" type="url" :label="__('Varsayılan görüşme bağlantısı')" :hint="__('Zoom bağlı değilse randevularda bu bağlantı verilir.')" :value="$s('appointments.default_meeting_url')" placeholder="https://" /></div>
            </div>
        </x-admin.section>

        <x-admin.section id="whatsapp" icon="whatsapp" :title="__('WhatsApp şablonları')" :description="__('Meta Business\'ta onaylanan şablon adları (küçük harf, rakam, alt çizgi). Boş bırakılan bildirim WhatsApp ile gönderilmez. Gönderim için .env\'de WHATSAPP_DRIVER=cloud ve anahtarlar gerekir.')">
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (['appointment_booked' => __('Randevu alındı'), 'appointment_reminder' => __('Randevu hatırlatma'), 'event_reminder' => __('Etkinlik hatırlatma'), 'waitlist_offer' => __('Bekleme listesi teklifi'), 'order_shipped' => __('Sipariş kargoya verildi')] as $k => $label)
                    <x-ui.input :name="'whatsapp[templates]['.$k.']'" :label="$label" :value="data_get(setting('whatsapp.templates', []), $k)" class="font-mono" />
                @endforeach
            </div>
        </x-admin.section>

        <x-admin.section id="analitik" icon="chart" :title="__('Analitik')" :description="__('Yalnız çerez onayı veren ziyaretçilerde yüklenir.')">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="analytics[ga4_id]" :label="__('GA4 ölçüm kimliği')" :value="$s('analytics.ga4_id')" placeholder="G-XXXXXXX" class="font-mono" />
                <x-ui.input name="analytics[meta_pixel_id]" :label="__('Meta Pixel kimliği')" :value="$s('analytics.meta_pixel_id')" class="font-mono" />
            </div>
        </x-admin.section>

        <x-admin.section id="moduller" icon="toggle" :title="__('Modüller')" :description="__('Kapatılan modülün sayfaları 404 verir, menü ve bağlantıları kalkar; veri silinmez.')">
            <div class="-my-3 divide-y divide-line">
                @foreach ([
                    'certificates' => [__('Sertifika'), __('Kurs tamamlayana doğrulanabilir sertifika.')],
                    'appointments' => [__('Danışmanlık randevuları'), __('Paket satışı ve takvimden randevu.')],
                    'event_capacity' => [__('Etkinlik kontenjanı ve bekleme listesi'), __('Dolan oturumda bekleme listesi açılır.')],
                    'membership_page' => [__('Üyelik (abonelik)'), __('Abonelik planları sayfası ve satışı.')],
                    'shop' => [__('Mağaza'), __('E-kitap ve kargolu ürün satışı.')],
                ] as $k => [$label, $desc])
                    <x-ui.switch :name="'features_'.$k" :checked="feature($k)" :description="$desc">{{ $label }}</x-ui.switch>
                @endforeach
            </div>
        </x-admin.section>

        <div class="sticky bottom-0 z-20 -mx-4 mt-2 flex items-center justify-end gap-3 border-t border-line bg-surface/95 px-4 py-3 backdrop-blur lg:-mx-8 lg:px-8">
            <p class="mr-auto hidden text-sm text-muted sm:block">{{ __('Değişiklikler kaydedilene kadar uygulanmaz.') }}</p>
            <x-ui.button type="submit">{{ __('Ayarları kaydet') }}</x-ui.button>
        </div>
    </form>
</x-layouts.admin>
