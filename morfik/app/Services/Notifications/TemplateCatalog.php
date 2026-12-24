<?php

namespace App\Services\Notifications;

use App\Models\NotificationTemplate;
use Throwable;

/**
 * Düzenlenebilir e-posta şablonları: anahtar, etiket, yer tutucular (örnek değerle) ve koddaki varsayılan metin.
 * Yönetimde kayıt yoksa ya da kapalıysa Transactional koddaki metni gönderir. Yer tutucu biçimi: {ad}.
 */
final class TemplateCatalog
{
    /** @return array<string, array{label: string, group: string, feature: ?string, vars: array<string, array{0: string, 1: string}>, subject: string, body: string, action: ?string}> */
    public static function all(): array
    {
        $name = ['ad' => [__('Alıcının adı'), 'Ayşe Yılmaz']];
        $order = ['siparis_no' => [__('Sipariş no'), 'MP-1042'], 'toplam' => [__('Toplam tutar'), '₺1.500']];

        return [
            'order_paid' => [
                'label' => __('Ödeme alındı'), 'group' => __('Satış'), 'feature' => null,
                'vars' => $name + $order + ['urunler' => [__('Ürünler (virgülle)'), 'Bilinçaltı Sembol Dili']],
                'subject' => __('Ödemeniz alındı — {siparis_no}'),
                'body' => __("Siparişinizi aldık, teşekkürler. Sipariş no: {siparis_no}\nÜrünler: {urunler}\nToplam: {toplam}\nEğitimlerinize, biletlerinize ve randevularınıza panelinizden ulaşabilirsiniz."),
                'action' => __('Panelime git'),
            ],
            'bank_transfer_pending' => [
                'label' => __('Havale bilgileri'), 'group' => __('Satış'), 'feature' => null,
                'vars' => $name + $order + ['son_tarih' => [__('Son ödeme tarihi'), '27.12.2026']],
                'subject' => __('Havale bilgileriniz — {siparis_no}'),
                'body' => __("Siparişiniz oluşturuldu. Tutar: {toplam}\nHavale açıklamasına sipariş numaranızı ({siparis_no}) yazın ve dekontunuzu sipariş sayfasından yükleyin.\nÖdeme {son_tarih} tarihine kadar beklenir."),
                'action' => __('Havale bilgileri ve dekont'),
            ],
            'order_shipped' => [
                'label' => __('Sipariş kargoya verildi'), 'group' => __('Satış'), 'feature' => 'shop',
                'vars' => $name + ['siparis_no' => $order['siparis_no'], 'kargo_firmasi' => [__('Kargo firması'), 'Aras Kargo'], 'takip_no' => [__('Takip no'), '1234567890'], 'adres' => [__('Teslimat adresi'), 'Lefkoşa / KKTC']],
                'subject' => __('Siparişiniz kargoya verildi — {siparis_no}'),
                'body' => __("{siparis_no} numaralı siparişiniz kargoya verildi.\nKargo firması: {kargo_firmasi} · Takip no: {takip_no}\nTeslimat adresi: {adres}"),
                'action' => __('Siparişlerim'),
            ],
            'appointment_booked' => self::appointment(__('Randevu alındı'), __('Randevunuz oluşturuldu'), $name),
            'appointment_reminder' => self::appointment(__('Randevu hatırlatma'), __('Randevu hatırlatma'), $name),
            'appointment_rescheduled' => self::appointment(__('Randevu taşındı'), __('Randevunuz yeni saate taşındı'), $name),
            'appointment_link' => self::appointment(__('Görüşme bağlantısı hazır'), __('Görüşme bağlantınız hazır'), $name),
            'appointment_cancelled' => [
                'label' => __('Randevu iptal edildi'), 'group' => __('Danışmanlık'), 'feature' => 'appointments',
                'vars' => $name + ['tarih' => [__('Tarih ve saat'), '28 Aralık 2026 Pazartesi 14:00'], 'iade_bilgisi' => [__('Hak iadesi cümlesi (iade yoksa boş)'), 'Görüşme hakkınız iade edildi; panelinizden yeni randevu alabilirsiniz.']],
                'subject' => __('Randevunuz iptal edildi'),
                'body' => __("{tarih} tarihli danışmanlık görüşmeniz iptal edildi.\n{iade_bilgisi}"),
                'action' => __('Randevularım'),
            ],
            'event_reminder' => [
                'label' => __('Etkinlik hatırlatma'), 'group' => __('Etkinlik'), 'feature' => null,
                'vars' => $name + ['etkinlik' => [__('Etkinlik'), 'Bilinçaltı Sembol Dili'], 'tarih' => [__('Tarih ve saat'), '5 Ocak 2027 Salı 19:00'], 'yer' => [__('Yer / bağlantı bilgisi'), 'Lefkoşa'], 'gunler' => [__('Çok günlü oturumda günler'), '']],
                'subject' => __('Etkinlik hatırlatma: {etkinlik}'),
                'body' => __("{etkinlik} etkinliği {tarih} tarihinde. Yer: {yer}\nGirişte biletinizin QR kodunu göstermeniz yeterli."),
                'action' => __('Biletlerim'),
            ],
            'waitlist_offer' => [
                'label' => __('Bekleme listesi: yer açıldı'), 'group' => __('Etkinlik'), 'feature' => 'event_capacity',
                'vars' => $name + ['etkinlik' => [__('Etkinlik'), 'Bilinçaltı Sembol Dili'], 'son_tarih' => [__('Ayırma bitişi'), '29.12.2026 18:00']],
                'subject' => __('Yer açıldı: {etkinlik}'),
                'body' => __("Beklediğiniz oturumda yer açıldı. Yeriniz {son_tarih} tarihine kadar sizin için ayrıldı.\nSüre dolarsa yer sıradaki kişiye geçer."),
                'action' => __('Satın al'),
            ],
            'subscription_expiring' => [
                'label' => __('Abonelik bitiyor'), 'group' => __('Üyelik'), 'feature' => 'membership_page',
                'vars' => $name + ['plan' => [__('Plan'), 'Yıllık plan'], 'bitis' => [__('Bitiş tarihi'), '31.12.2026']],
                'subject' => __('Aboneliğiniz yakında bitiyor'),
                'body' => __("{plan} aboneliğiniz {bitis} tarihinde sona eriyor.\nKesintisiz erişim için süre bitmeden yenileyebilirsiniz; kalan süreniz korunur."),
                'action' => __('Aboneliği yenile'),
            ],
            'subscription_expired' => [
                'label' => __('Abonelik sona erdi'), 'group' => __('Üyelik'), 'feature' => 'membership_page',
                'vars' => $name + ['plan' => [__('Plan'), 'Yıllık plan']],
                'subject' => __('Aboneliğiniz sona erdi'),
                'body' => __('{plan} aboneliğiniz sona erdi. Satın aldığınız eğitimlere erişiminiz devam eder.'),
                'action' => __('Yeniden abone ol'),
            ],
            'certificate_issued' => [
                'label' => __('Sertifika hazır'), 'group' => __('Eğitim'), 'feature' => 'certificates',
                'vars' => $name + ['egitim' => [__('Eğitim'), 'Evrensel Kuantum Yasaları']],
                'subject' => __('Sertifikanız hazır'),
                'body' => __('Tebrikler! {egitim} eğitimini tamamladınız ve sertifikanız hazır.'),
                'action' => __('Sertifikalarım'),
            ],
            'contact_message' => [
                'label' => __('İletişim formu (yönetime)'), 'group' => __('Yönetim'), 'feature' => null,
                'vars' => ['gonderen' => [__('Gönderen adı'), 'Ali Demir'], 'eposta' => [__('Gönderen e-postası'), 'ali@example.com'], 'telefon' => [__('Telefon'), '0533 000 00 00'], 'konu' => [__('Konu'), 'Etkinlik hakkında'], 'mesaj' => [__('Mesaj'), 'Merhaba, ocak atölyesi için yer var mı?']],
                'subject' => __('Yeni iletişim mesajı: {gonderen}'),
                'body' => __("Gönderen: {gonderen} <{eposta}> {telefon}\n{konu}\n{mesaj}"),
                'action' => __('Mesajlar'),
            ],
        ];
    }

    private static function appointment(string $label, string $subject, array $name): array
    {
        return [
            'label' => $label, 'group' => __('Danışmanlık'), 'feature' => 'appointments',
            'vars' => $name + ['tarih' => [__('Tarih ve saat'), '28 Aralık 2026 Pazartesi 14:00'], 'danisman' => [__('Danışman'), 'Ömer Oklu'], 'gorusme_bilgisi' => [__('Bağlantı / adres bilgisi'), 'Görüşme bağlantısı başlamadan kısa süre önce panelinizde görünür.']],
            'subject' => $subject,
            'body' => __("Danışmanlık görüşmeniz: {tarih} ({danisman})\n{gorusme_bilgisi}"),
            'action' => __('Randevularım'),
        ];
    }

    /** Kapalı modüllerin şablonları listelenmez. */
    public static function visible(): array
    {
        return array_filter(self::all(), fn ($t) => $t['feature'] === null || feature($t['feature']));
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::all());
    }

    /** @return array<string, string> ad => örnek değer */
    public static function samples(string $key): array
    {
        return array_map(fn ($v) => $v[1], self::all()[$key]['vars'] ?? []);
    }

    /** Yönetimde kaydedilmiş ve açık şablon; yoksa null (koddaki metin kullanılır). */
    public static function override(string $key): ?NotificationTemplate
    {
        if (! self::has($key)) {
            return null;
        }
        try {
            return NotificationTemplate::where('key', $key)->where('is_active', true)->first();
        } catch (Throwable) {
            return null;
        }
    }

    /** {ad} biçimli yer tutucuları doldurur; bilinmeyen yer tutucu olduğu gibi kalır. */
    public static function render(string $text, array $vars): string
    {
        return preg_replace_callback('/\{([a-z_]+)\}/', fn ($m) => array_key_exists($m[1], $vars) ? (string) $vars[$m[1]] : $m[0], $text);
    }

    /** Metinde geçen ama bu şablonda olmayan yer tutucular. @return list<string> */
    public static function unknownPlaceholders(string $key, string $text): array
    {
        preg_match_all('/\{([a-z_]+)\}/', $text, $m);

        return array_values(array_map(fn ($p) => '{'.$p.'}', array_diff(array_unique($m[1]), array_keys(self::all()[$key]['vars'] ?? []))));
    }

    /** @return array{subject: string, lines: list<string>, action: ?string} */
    public static function compose(string $subject, string $body, ?string $action, array $vars): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', self::render($body, $vars))), fn ($l) => $l !== ''));

        return ['subject' => trim(self::render($subject, $vars)), 'lines' => $lines, 'action' => filled($action) ? self::render((string) $action, $vars) : null];
    }
}
