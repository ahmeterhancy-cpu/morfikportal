<?php

namespace App\Support;

use App\Enums\Role;
use Illuminate\Support\Facades\Auth;

/**
 * Site, mobil alt sekme, panel ve yönetim menüleri tek yerde.
 * Kapalı modüller (feature) menüden kalkar; yönetim menüsü role göre süzülür.
 */
final class Navigation
{
    /** @return list<array{label: string, url: string, match: string}> */
    public static function site(): array
    {
        return self::filter([
            ['label' => __('Eğitimler'), 'url' => '/egitimler', 'match' => 'egitimler*'],
            ['label' => __('Etkinlikler'), 'url' => '/etkinlikler', 'match' => 'etkinlikler*'],
            ['label' => __('Eğitmenler'), 'url' => '/egitmenler', 'match' => 'egitmenler*'],
            ['label' => __('Danışmanlık'), 'url' => '/danismanlik', 'match' => 'danismanlik*', 'feature' => 'appointments'],
            ['label' => __('Şifa ve Enerji'), 'url' => '/sifa-ve-enerji', 'match' => 'sifa-ve-enerji*', 'feature' => 'appointments'],
            ['label' => __('Üyelik'), 'url' => '/uyelik', 'match' => 'uyelik*', 'feature' => 'membership_page'],
            ['label' => __('Mağaza'), 'url' => '/magaza', 'match' => 'magaza*', 'feature' => 'shop'],
            ['label' => __('Hakkımızda'), 'url' => '/hakkimizda', 'match' => 'hakkimizda'],
            ['label' => __('İletişim'), 'url' => '/iletisim', 'match' => 'iletisim'],
        ]);
    }

    /** @return list<array{label: string, url: string, match: string}> */
    public static function footerLegal(): array
    {
        return self::filter([
            ['label' => __('KVKK Aydınlatma Metni'), 'url' => '/yasal/kvkk', 'match' => 'yasal/kvkk'],
            ['label' => __('Gizlilik Politikası'), 'url' => '/yasal/gizlilik', 'match' => 'yasal/gizlilik'],
            ['label' => __('Çerez Politikası'), 'url' => '/yasal/cerez', 'match' => 'yasal/cerez'],
            ['label' => __('Mesafeli Satış Sözleşmesi'), 'url' => '/yasal/mesafeli-satis', 'match' => 'yasal/mesafeli-satis'],
            ['label' => __('İade ve İptal Koşulları'), 'url' => '/yasal/iade', 'match' => 'yasal/iade'],
        ]);
    }

    /**
     * Alt bilgi "Keşfet" ekleri (üst menü dolu olduğu için yalnız alt bilgide): Blog, SSS ve
     * Yönetim › Sayfalar'da "Alt bilgide göster" işaretli yayımlanmış sayfalar.
     *
     * @return list<array{label: string, url: string, match: string}>
     */
    public static function footerExtra(): array
    {
        $attrs = request()->attributes;
        if (! $attrs->has('mp.footer_pages')) {
            try {
                $attrs->set('mp.footer_pages', \App\Models\Page::where('kind', 'page')->where('show_in_footer', true)->where('status', 'published')->orderBy('title')->get(['slug', 'title']));
            } catch (\Throwable) {
                $attrs->set('mp.footer_pages', collect());
            }
        }
        $pages = $attrs->get('mp.footer_pages');

        return array_merge(self::filter([
            ['label' => __('Blog'), 'url' => '/blog', 'match' => 'blog*', 'feature' => 'blog'],
            ['label' => __('Sık sorulan sorular'), 'url' => '/sss', 'match' => 'sss'],
        ]), $pages->map(fn ($p) => ['label' => $p->title, 'url' => $p->slug === 'hakkimizda' ? '/hakkimizda' : '/sayfa/'.$p->slug, 'match' => 'sayfa/'.$p->slug])->all());
    }

    /** Mobil alt sekme çubuğu (site). */
    public static function mobileTabs(): array
    {
        return [
            ['label' => __('Ana sayfa'), 'url' => '/', 'match' => '/', 'icon' => 'home'],
            ['label' => __('Eğitimler'), 'url' => '/egitimler', 'match' => 'egitimler*', 'icon' => 'book'],
            ['label' => __('Sepet'), 'url' => '/sepet', 'match' => 'sepet*', 'icon' => 'cart'],
            ['label' => Auth::check() ? __('Panelim') : __('Giriş'), 'url' => Auth::check() ? '/panel' : '/giris', 'match' => Auth::check() ? 'panel*' : 'giris', 'icon' => 'user'],
        ];
    }

    /** Öğrenci paneli. */
    public static function panel(): array
    {
        return self::filter([
            ['label' => __('Özet'), 'url' => '/panel', 'match' => 'panel', 'icon' => 'home'],
            ['label' => __('Eğitimlerim'), 'url' => '/panel/egitimlerim', 'match' => 'panel/egitimlerim*', 'icon' => 'book'],
            ['label' => __('Biletlerim'), 'url' => '/panel/biletlerim', 'match' => 'panel/biletlerim*', 'icon' => 'ticket', 'feature' => 'event_capacity'],
            ['label' => __('Randevularım'), 'url' => '/panel/randevularim', 'match' => 'panel/randevularim*', 'icon' => 'calendar', 'feature' => 'appointments'],
            ['label' => __('Sertifikalarım'), 'url' => '/panel/sertifikalarim', 'match' => 'panel/sertifikalarim*', 'icon' => 'award', 'feature' => 'certificates'],
            ['label' => __('Soru & Cevap'), 'url' => '/panel/sorularim', 'match' => 'panel/sorularim*', 'icon' => 'help'],
            ['label' => __('Favorilerim'), 'url' => '/panel/favorilerim', 'match' => 'panel/favorilerim*', 'icon' => 'star'],
            ['label' => __('Siparişlerim'), 'url' => '/panel/siparislerim', 'match' => 'panel/siparislerim*', 'icon' => 'receipt'],
            ['label' => __('Dosyalarım'), 'url' => '/panel/dosyalarim', 'match' => 'panel/dosyalarim*', 'icon' => 'download', 'feature' => 'shop'],
            ['label' => __('Aboneliğim'), 'url' => '/panel/abonelik', 'match' => 'panel/abonelik*', 'icon' => 'repeat', 'feature' => 'membership_page'],
            ['label' => __('Hesabım'), 'url' => '/panel/hesabim', 'match' => 'panel/hesabim*', 'icon' => 'user'],
        ]);
    }

    /**
     * Yönetim menüsü, kullanıcının rolüne göre. `roles` yoksa yetkili tüm roller görür.
     *
     * @return list<array{label: string, url: string, match: string, group: string}>
     */
    public static function admin(?Role $role = null): array
    {
        $role ??= self::currentRole();
        $all = [Role::Admin, Role::Instructor, Role::Assistant];
        $manage = [Role::Admin, Role::Instructor];
        $admin = [Role::Admin];

        $items = [
            ['label' => __('Gösterge Paneli'), 'url' => '/yonetim', 'match' => 'yonetim', 'icon' => 'grid', 'group' => __('Genel'), 'roles' => $all],
            ['label' => __('Profilim'), 'url' => '/yonetim/profilim', 'icon' => 'user', 'match' => 'yonetim/profilim', 'group' => __('Genel'), 'roles' => [Role::Instructor]],
            // Eğitim: online + hibrit kurslar ve içerik araçları
            ['label' => __('Kurslar'), 'url' => '/yonetim/kurslar', 'icon' => 'book', 'match' => 'yonetim/kurslar*', 'except' => 'yonetim/kurslar/yeni', 'group' => __('Eğitim'), 'roles' => $manage],
            ['label' => __('Kurs Oluşturucu'), 'url' => '/yonetim/kurslar/yeni', 'icon' => 'plus', 'match' => 'yonetim/kurslar/yeni', 'group' => __('Eğitim'), 'roles' => $manage],
            ['label' => __('Sınavlar'), 'url' => '/yonetim/sinavlar', 'icon' => 'file', 'match' => 'yonetim/sinav*', 'group' => __('Eğitim'), 'roles' => $all],
            ['label' => __('İçe aktar'), 'url' => '/yonetim/ice-aktar', 'icon' => 'layers', 'match' => 'yonetim/ice-aktar*', 'group' => __('Eğitim'), 'roles' => $manage],
            ['label' => __('Kategoriler'), 'url' => '/yonetim/kategoriler', 'icon' => 'tag', 'match' => 'yonetim/kategoriler*', 'group' => __('Eğitim'), 'roles' => $admin],
            ['label' => __('Eğitmenler'), 'url' => '/yonetim/egitmenler', 'icon' => 'users', 'match' => 'yonetim/egitmenler*', 'group' => __('Eğitim'), 'roles' => $admin],
            // Yüz yüze: etkinlik, atölye/kamp, canlı online; oturum ve yoklama
            ['label' => __('Etkinlikler'), 'url' => '/yonetim/etkinlikler', 'icon' => 'calendar', 'match' => 'yonetim/etkinlikler*', 'group' => __('Yüz Yüze'), 'roles' => $all],
            ['label' => __('Oturumlar & Yoklama'), 'url' => '/yonetim/oturumlar', 'icon' => 'ticket', 'match' => 'yonetim/oturumlar*', 'group' => __('Yüz Yüze'), 'roles' => $all],
            ['label' => __('Takvim'), 'url' => '/yonetim/takvim', 'icon' => 'clock', 'match' => 'yonetim/takvim*', 'group' => __('Yüz Yüze'), 'roles' => $all],
            ['label' => __('Danışmanlık'), 'url' => '/yonetim/danismanlik', 'icon' => 'phone', 'match' => 'yonetim/danismanlik*', 'except' => ['yonetim/danismanlik/takvim*', 'yonetim/danismanlik/musaitlik*'], 'group' => __('Hizmetler'), 'roles' => $manage, 'feature' => 'appointments'],
            ['label' => __('Randevu Takvimi'), 'url' => '/yonetim/danismanlik/takvim', 'icon' => 'clock', 'match' => 'yonetim/danismanlik/takvim*', 'group' => __('Hizmetler'), 'roles' => $all, 'feature' => 'appointments'],
            ['label' => __('Abonelik Planları'), 'url' => '/yonetim/abonelikler', 'icon' => 'repeat', 'match' => 'yonetim/abonelikler*', 'except' => 'yonetim/abonelikler/aboneler*', 'group' => __('Hizmetler'), 'roles' => $admin, 'feature' => 'membership_page'],
            ['label' => __('Aboneler'), 'url' => '/yonetim/abonelikler/aboneler', 'icon' => 'users', 'match' => 'yonetim/abonelikler/aboneler*', 'group' => __('Hizmetler'), 'roles' => $admin, 'feature' => 'membership_page'],
            ['label' => __('Siparişler & Ödemeler'), 'url' => '/yonetim/siparisler', 'icon' => 'receipt', 'match' => 'yonetim/siparisler*', 'group' => __('Satış'), 'roles' => $admin],
            ['label' => __('Ürünler'), 'url' => '/yonetim/urunler', 'icon' => 'box', 'match' => 'yonetim/urunler*', 'group' => __('Satış'), 'roles' => $admin, 'feature' => 'shop'],
            ['label' => __('Hakedişler'), 'url' => '/yonetim/hakedisler', 'icon' => 'wallet', 'match' => 'yonetim/hakedisler*', 'group' => __('Satış'), 'roles' => $admin],
            ['label' => __('Müsaitliğim'), 'url' => '/yonetim/danismanlik/musaitlik', 'icon' => 'clock', 'match' => 'yonetim/danismanlik/musaitlik*', 'group' => __('Genel'), 'roles' => [Role::Instructor], 'feature' => 'appointments'],
            ['label' => __('Müsaitlik'), 'url' => '/yonetim/danismanlik/musaitlik', 'icon' => 'clock', 'match' => 'yonetim/danismanlik/musaitlik*', 'group' => __('Hizmetler'), 'roles' => $admin, 'feature' => 'appointments'],
            ['label' => __('Kazançlarım'), 'url' => '/yonetim/kazanclarim', 'icon' => 'wallet', 'match' => 'yonetim/kazanclarim*', 'group' => __('Genel'), 'roles' => [Role::Instructor]],
            ['label' => __('Kuponlar'), 'url' => '/yonetim/kuponlar', 'icon' => 'percent', 'match' => 'yonetim/kuponlar*', 'group' => __('Satış'), 'roles' => $admin],
            ['label' => __('Öğrenciler'), 'url' => '/yonetim/ogrenciler', 'icon' => 'users', 'match' => 'yonetim/ogrenciler*', 'group' => __('Satış'), 'roles' => $admin],
            ['label' => __('Kullanıcılar'), 'url' => '/yonetim/kullanicilar', 'match' => 'yonetim/kullanicilar*', 'icon' => 'shield', 'group' => __('Satış'), 'roles' => $admin],
            ['label' => __('Sertifikalar'), 'url' => '/yonetim/sertifikalar', 'icon' => 'award', 'match' => 'yonetim/sertifikalar*', 'group' => __('Topluluk'), 'roles' => $manage, 'feature' => 'certificates'],
            ['label' => __('Sertifika Şablonları'), 'url' => '/yonetim/sertifika-sablonlari', 'icon' => 'award', 'match' => 'yonetim/sertifika-sablon*', 'group' => __('Topluluk'), 'roles' => $admin, 'feature' => 'certificates'],
            ['label' => __('Yorumlar & Soru-Cevap'), 'url' => '/yonetim/yorumlar', 'icon' => 'star', 'match' => ['yonetim/yorumlar*', 'yonetim/sorular*'], 'group' => __('Topluluk'), 'roles' => $all],
            ['label' => __('Bülten Aboneleri'), 'url' => '/yonetim/bulten', 'icon' => 'mail', 'match' => 'yonetim/bulten*', 'group' => __('Topluluk'), 'roles' => $admin],
            ['label' => __('Hesap Kapatma Talepleri'), 'url' => '/yonetim/hesap-kapatma', 'icon' => 'shield', 'match' => 'yonetim/hesap-kapatma*', 'group' => __('Topluluk'), 'roles' => $admin],
            ['label' => __('Ana Sayfa & Duyurular'), 'url' => '/yonetim/ana-sayfa', 'icon' => 'layout', 'match' => ['yonetim/ana-sayfa*', 'yonetim/duyurular*'], 'group' => __('Site'), 'roles' => $admin],
            ['label' => __('Sayfalar'), 'url' => '/yonetim/sayfalar', 'icon' => 'file', 'match' => 'yonetim/sayfalar*', 'group' => __('Site'), 'roles' => $admin],
            ['label' => __('SSS'), 'url' => '/yonetim/sss', 'icon' => 'help', 'match' => 'yonetim/sss*', 'group' => __('Site'), 'roles' => $admin],
            ['label' => __('Blog'), 'url' => '/yonetim/blog', 'icon' => 'file', 'match' => 'yonetim/blog*', 'group' => __('Site'), 'roles' => $admin, 'feature' => 'blog'],
            ['label' => __('Site Metinleri'), 'url' => '/yonetim/site-metinleri', 'icon' => 'type', 'match' => 'yonetim/site-metinleri*', 'group' => __('Site'), 'roles' => $admin],
            ['label' => __('İletişim Mesajları'), 'url' => '/yonetim/mesajlar', 'icon' => 'inbox', 'match' => 'yonetim/mesajlar*', 'group' => __('Site'), 'roles' => [Role::Admin, Role::Assistant]],
            ['label' => __('E-posta Şablonları'), 'url' => '/yonetim/bildirim-sablonlari', 'icon' => 'mail', 'match' => 'yonetim/bildirim-sablonlari*', 'group' => __('Site'), 'roles' => $admin],
            ['label' => __('Raporlar'), 'url' => '/yonetim/raporlar', 'icon' => 'chart', 'match' => 'yonetim/raporlar*', 'group' => __('Satış'), 'roles' => $admin],
            ['label' => __('Ayarlar'), 'url' => '/yonetim/ayarlar', 'icon' => 'settings', 'match' => 'yonetim/ayarlar*', 'group' => __('Site'), 'roles' => $admin],
        ];

        return array_values(array_filter(self::filter($items), fn ($i) => $role && in_array($role, $i['roles'], true)));
    }

    public static function currentRole(): ?Role
    {
        $user = Auth::user();
        if (! $user) {
            return null;
        }
        foreach ([Role::Admin, Role::Instructor, Role::Assistant] as $role) {
            if ($user->hasRole($role->value)) {
                return $role;
            }
        }

        return null;
    }

    /** $except: eşleşse de etkin sayılmayan alt yol (ör. Kurslar menüsü, Kurs Oluşturucu açıkken etkin görünmez). */
    public static function isActive(string|array $match, string|array|null $except = null): bool
    {
        if ($except !== null && request()->is(...(array) $except)) {
            return false;
        }

        return $match === '/' ? request()->path() === '/' : request()->is(...(array) $match);
    }

    /** `feature` anahtarı kapalı olan öğeleri kaldırır. */
    private static function filter(array $items): array
    {
        return array_values(array_filter($items, fn ($i) => empty($i['feature']) || feature($i['feature'])));
    }
}
