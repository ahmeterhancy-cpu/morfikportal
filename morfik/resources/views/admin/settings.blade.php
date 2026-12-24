@php($s = fn (string $k, $d = '') => setting($k, $d))
@php($tl = fn ($k) => $k ? number_format($k / 100, 2, ',', '.') : '')
@php($sections = [
    'site' => [__('Site ve şirket'), 'building'],
    'iletisim' => [__('İletişim'), 'phone'],
    'odeme' => [__('Ödeme'), 'card'],
    'kargo' => [__('Kargo'), 'truck'],
    'paylar' => [__('Satış payları'), 'wallet'],
    'randevu' => [__('Randevu'), 'clock'],
    'bildirimler' => [__('Bildirimler'), 'mail'],
    'whatsapp' => [__('WhatsApp'), 'whatsapp'],
    'analitik' => [__('Analitik'), 'chart'],
    'moduller' => [__('Modüller'), 'toggle'],
    'entegrasyonlar' => [__('Entegrasyonlar'), 'layers'],
])
<x-layouts.admin :title="__('Ayarlar')" :subtitle="__('Site bilgileri, ödeme, kargo ve modüller')">
    <x-slot:actions><x-ui.button type="submit" form="ayarlar-form" size="sm">{{ __('Kaydet') }}</x-ui.button></x-slot:actions>

    @if (session('status'))<x-ui.alert tone="success" class="mb-6">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>@endif

    @php($maintenance = app(\App\Services\Site\MaintenanceSwitch::class))
    @php($down = $maintenance->isOn())
    <section id="bakim" @class(['mb-8 flex flex-wrap items-center justify-between gap-4 rounded-lg border p-5 shadow-card', 'border-warning/40 bg-warning-50' => $down, 'border-line bg-surface' => ! $down])>
        <div class="flex min-w-0 items-center gap-3">
            <span @class(['grid size-9 shrink-0 place-items-center rounded-md', 'bg-warning/15 text-warning' => $down, 'bg-brand-50 text-brand' => ! $down])><x-layouts.icon name="toggle" class="size-5" /></span>
            <div class="min-w-0">
                <h2 class="text-base font-semibold">{{ __('Bakım modu') }} · <span @class(['text-warning' => $down, 'text-success' => ! $down])>{{ $down ? __('Açık') : __('Kapalı') }}</span></h2>
                <p class="text-sm text-muted">@if ($down){{ __('Ziyaretçiler bakım sayfasını görüyor.') }}@if ($maintenance->info()['since']) {{ __(':date tarihinden beri', ['date' => \Illuminate\Support\Carbon::createFromTimestamp($maintenance->info()['since'])->timezone(config('app.timezone'))->format('d.m.Y H:i')]) }}@endif @else{{ __('Site herkese açık.') }}@endif</p>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.maintenance.update') }}" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ $down ? __('Site herkese açılsın mı?') : __('Site bakım moduna alınsın mı? Ziyaretçiler siteye giremez.') }}">
            @csrf @method('PUT')
            <input type="hidden" name="enabled" value="{{ $down ? 0 : 1 }}">
            <x-ui.button type="submit" size="sm" :variant="$down ? 'primary' : 'secondary'">{{ $down ? __('Bakımı kapat, siteyi aç') : __('Bakım moduna al') }}</x-ui.button>
        </form>
    </section>

    <nav aria-label="{{ __('Ayar bölümleri') }}" class="sticky top-16 z-20 -mx-4 mb-8 border-b border-line bg-paper/95 px-4 backdrop-blur lg:-mx-8 lg:px-8">
        <ul class="-mb-px flex gap-1 overflow-x-auto py-2 [scrollbar-width:none]">
            @foreach ($sections as $id => [$label, $icon])
                <li class="shrink-0"><a href="#{{ $id }}" class="inline-flex h-8 items-center gap-1.5 rounded-md px-2.5 text-sm text-muted hover:bg-surface hover:text-ink"><x-layouts.icon :name="$icon" class="size-4" />{{ $label }}</a></li>
            @endforeach
        </ul>
    </nav>

    <form id="ayarlar-form" method="POST" action="{{ route('admin.settings.update') }}">@csrf @method('PUT')

        <x-admin.section id="site" icon="building" :title="__('Site ve şirket')">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="site[name]" :label="__('Site adı')" :value="$s('site.name')" required />
                <x-ui.input name="site[tagline]" :label="__('Slogan')" :value="$s('site.tagline')" />
                <div class="sm:col-span-2"><x-ui.input name="company[title]" :label="__('Yasal unvan')" :value="$s('company.title')" required /></div>
                <x-ui.input name="company[tax_office]" :label="__('Vergi dairesi')" :value="$s('company.tax_office')" />
                <x-ui.input name="company[tax_number]" :label="__('Vergi no')" :value="$s('company.tax_number')" />
                <div class="sm:col-span-2"><x-ui.textarea name="site[meta_description]" :label="__('Arama motoru açıklaması (varsayılan)')" rows="2" maxlength="300">{{ $s('site.meta_description') }}</x-ui.textarea></div>
                <div class="sm:col-span-2"><x-ui.input name="site[footer_text]" :label="__('Alt bilgi metni')" :value="$s('site.footer_text')" maxlength="300" /></div>
            </div>
        </x-admin.section>

        <x-admin.section id="iletisim" icon="phone" :title="__('İletişim ve sosyal medya')">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="contact[phone]" type="tel" :label="__('Telefon')" :value="$s('contact.phone')" />
                <x-ui.input name="contact[email]" type="email" :label="__('E-posta')" :value="$s('contact.email')" />
                <x-ui.input name="contact[whatsapp]" type="tel" :label="__('WhatsApp numarası')" :value="$s('contact.whatsapp')" />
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

        <x-admin.section id="odeme" icon="card" :title="__('Ödeme')">
            <div class="divide-y divide-line">
                <x-ui.switch name="payment_card_enabled" :checked="$s('payment.card_enabled', true)">{{ __('Kart ile ödeme') }}</x-ui.switch>
                <x-ui.switch name="payment_bank_transfer_enabled" :checked="$s('payment.bank_transfer_enabled', true)">{{ __('Havale / EFT') }}</x-ui.switch>
            </div>
            <div class="mt-4 max-w-56"><x-ui.input name="payment[bank_transfer_expiry_days]" type="number" min="1" :label="__('Havale bekleme süresi (gün)')" :value="$s('payment.bank_transfer_expiry_days', 3)" /></div>

            <div class="mt-6 border-t border-line pt-5">
                <p class="text-sm font-medium">{{ __('Banka hesapları') }}</p>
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

        <x-admin.section id="kargo" icon="truck" :title="__('Kargo')">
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

        <x-admin.section id="paylar" icon="wallet" :title="__('Satış payları')">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-ui.input name="commission[system_pct]" type="number" min="0" max="100" :label="__('Sistem payı (%)')" :value="$s('commission.system_pct', 15)" required />
                <x-ui.input name="commission[manager_pct]" type="number" min="0" max="100" :label="__('Yönetici payı (%)')" :value="$s('commission.manager_pct', 15)" required />
                <x-ui.input name="commission[instructor_pct]" type="number" min="0" max="100" :label="__('Eğitmen payı (%)')" :value="$s('commission.instructor_pct', 70)" required />
            </div>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <x-ui.select name="commission[manager_user_id]" :label="__('Yönetici payı hangi hesaba gider?')" :value="$s('commission.manager_user_id')" :options="$managers" :placeholder="__('Seçin')" />
                <x-ui.input name="commission[hold_days]" type="number" min="0" max="90" :label="__('İade süresi (gün)')" :value="$s('commission.hold_days', 14)" required />
            </div>
        </x-admin.section>

        <x-admin.section id="randevu" icon="clock" :title="__('Randevu kuralları')">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="appointments[cancel_hours]" type="number" min="0" :label="__('İptal süresi (saat)')" :value="$s('appointments.cancel_hours', 24)" />
                <x-ui.input name="appointments[reminder_hours]" type="number" min="0" :label="__('Hatırlatma (saat önce)')" :value="$s('appointments.reminder_hours', 24)" />
                <x-ui.input name="appointments[link_visible_minutes]" type="number" min="0" :label="__('Bağlantı görünme (dk önce)')" :value="$s('appointments.link_visible_minutes', 15)" />
                <x-ui.input name="appointments[min_lead_hours]" type="number" min="0" :label="__('En geç randevu (saat önce)')" :value="$s('appointments.min_lead_hours', 12)" />
                <div class="sm:col-span-2"><x-ui.input name="appointments[default_meeting_url]" type="url" :label="__('Varsayılan görüşme bağlantısı')" :value="$s('appointments.default_meeting_url')" placeholder="https://" /></div>
            </div>
        </x-admin.section>

        <x-admin.section id="bildirimler" icon="mail" :title="__('Bildirimler')">
            <div class="grid gap-4 sm:grid-cols-2 sm:items-end">
                <x-ui.input name="notifications[admin_email]" type="email" :label="__('Yönetim bildirim e-postası')" :value="$s('notifications.admin_email')" :placeholder="$s('contact.email') ?: 'ornek@morfikportal.com'" />
                <div class="sm:pb-1"><x-ui.button :href="route('admin.notification-templates.index')" variant="secondary" size="sm">{{ __('E-posta şablonlarını düzenle') }}</x-ui.button></div>
            </div>
        </x-admin.section>

        <x-admin.section id="whatsapp" icon="whatsapp" :title="__('WhatsApp şablonları')">
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (['appointment_booked' => __('Randevu alındı'), 'appointment_reminder' => __('Randevu hatırlatma'), 'event_reminder' => __('Etkinlik hatırlatma'), 'waitlist_offer' => __('Bekleme listesi teklifi'), 'order_shipped' => __('Sipariş kargoya verildi')] as $k => $label)
                    <x-ui.input :name="'whatsapp[templates]['.$k.']'" :label="$label" :value="data_get(setting('whatsapp.templates', []), $k)" class="font-mono" />
                @endforeach
            </div>
        </x-admin.section>

        <x-admin.section id="analitik" icon="chart" :title="__('Analitik')">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="analytics[ga4_id]" :label="__('GA4 ölçüm kimliği')" :value="$s('analytics.ga4_id')" placeholder="G-XXXXXXX" class="font-mono" />
                <x-ui.input name="analytics[meta_pixel_id]" :label="__('Meta Pixel kimliği')" :value="$s('analytics.meta_pixel_id')" class="font-mono" />
            </div>
        </x-admin.section>

        <x-admin.section id="moduller" icon="toggle" :title="__('Modüller')">
            <div class="-my-3 divide-y divide-line">
                @foreach ([
                    'certificates' => [__('Sertifika'), null],
                    'appointments' => [__('Danışmanlık randevuları'), null],
                    'event_capacity' => [__('Etkinlik kontenjanı ve bekleme listesi'), null],
                    'membership_page' => [__('Üyelik (abonelik)'), null],
                    'shop' => [__('Mağaza'), null],
                    'blog' => [__('Blog'), null],
                ] as $k => [$label, $desc])
                    <x-ui.switch :name="'features_'.$k" :checked="feature($k)">{{ $label }}</x-ui.switch>
                @endforeach
            </div>
        </x-admin.section>

        <x-admin.section id="entegrasyonlar" icon="layers" :title="__('Entegrasyonlar')" :description="__('.env dosyasından, salt okunur')">
            <ul class="-my-3 divide-y divide-line">
                @foreach ($integrations as $i)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                        <span class="min-w-0"><span class="block text-sm font-medium">{{ $i['name'] }}</span><span class="block font-mono text-xs text-muted">{{ $i['detail'] }}</span></span>
                        <x-ui.badge :tone="$i['tone']">{{ $i['status'] }}</x-ui.badge>
                    </li>
                @endforeach
            </ul>
        </x-admin.section>

        <div class="sticky bottom-0 z-20 -mx-4 mt-2 flex items-center justify-end gap-3 border-t border-line bg-surface/95 px-4 py-3 backdrop-blur lg:-mx-8 lg:px-8">
            <x-ui.button type="submit">{{ __('Ayarları kaydet') }}</x-ui.button>
        </div>
    </form>
</x-layouts.admin>
