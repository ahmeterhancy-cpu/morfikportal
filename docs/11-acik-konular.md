# 11 — Açık konular

Karar gelene kadar `Varsayılan` ile ilerlenir ve `ilerleme.md`'ye yazılır.

| # | Konu | Neden önemli | Varsayılan | Karar |
|---|---|---|---|---|
| 1 | Hosting ayrıntıları (document root, Remote MySQL, cron PHP 8.3 yolu, SMTP limiti) | Yayın yöntemi | Yöntem B, kök dizin | Yöntem B (kullanıcı), test edilecek |
| 2 | **Tiko API dokümanı** (uç nokta, imza, callback, test kartı, taksit) | Faz 5 başlamadan şart | Yok, tahmin edilmez; FakeGateway ile ilerle | Bekleniyor |
| 3 | Havale banka bilgisi, otomatik iptal süresi | Sipariş akışı | 3 gün | |
| 4 | Yüz yüze iptal/iade koşulları | Yasal metin | Admin elle | |
| 5 | Yasal metinler | Kayıt/ödeme kilidi | Kullanıcı hazırlayacak; hazır olana kadar kayıt/ödeme kapalı | Kullanıcı hazırlıyor |
| 6 | Tam yasal unvan, adres, vergi no, iletişim | Footer, sözleşme, fatura | Yer tutucu `Morfik Portal` | |
| 7 | Kitaplar sadece tanıtım mı, dış satın alma linki var mı? | Kapsam | Sadece tanıtım, link yok | |
| 8 | Abonelik plan yapısı (dönem, fiyat, kapsam), yüz yüze ayrıcalığı | Fiyatlandırma | Aylık+yıllık, kapsam: seçili kurslar, yüz yüze ayrıcalık yok | |
| 9 | Randevu iptal/erteleme süresi | Danışmanlık | 24 saat | |
| 10 | Zoom hesabı türü (Server-to-Server OAuth uygulaması) ve WhatsApp Business Cloud API (numara, Meta doğrulama, şablon onayı) | Faz 9/12 | `manual` toplantı linki ve `log` WhatsApp sürücüsü; anahtarlar gelince açılır | Kullanıcı: ikisi de gerekli |
| 11 | Video: Bunny mı Vimeo mu YouTube mu ağırlıklı? | Ders izleme, maliyet, imzalı URL | Bunny varsayılan, ders başına seçilebilir | Üçü de gerekli |
| 12 | e-Arşiv fatura | Otomatik fatura | İlk sürümde yok, `NullInvoiceProvider` | Gerekmiyor |
| 13 | İYS kaydı ve ETK onayı | Ticari ileti | ETK onayı toplanır | |
| 14 | Bülten servisi | Bülten bloğu | Sadece abone listesi | |
| 15 | Analitik/reklam (GA4, Meta Pixel) | Çerez onayı | Kimlik girilene kadar yüklenmez | |
| 16 | Sertifika kuralları, numara biçimi | Sertifika | `MP-2026-000001`, tüm ders/gün tamamlama | |
| 17 | Logo, marka renkleri, görsel yönü | Faz 1 | Faz 1'de iki yön önerilir | |
| 18 | Saat dilimi: KKTC için `Asia/Famagusta`; hosting sunucu saati | Randevu/hatırlatma | Uygulama Famagusta, DB uygulama saatinde (Famagusta) | Famagusta (kullanıcı) |
| 19 | Staging yok | Risk | İlk yükleme bakım modunda, kayıt/ödeme kapalı; `docs/08` sırası | Staging yok (kullanıcı) |

## Faz 14 sonrası: sizden beklenenler (kodda iş kalmadı)
| # | Ne | Neden | Nerede |
|---|---|---|---|
| A | **Tiko** geliştirici dokümanı ve anahtarları | Kart ödemesi olmadan yalnız havale çalışır; `TikoGateway` bilerek kapalı | `docs/06`, `docs/13` Adım 9 |
| B | Yasal metinler (7 adet) | Yayımlanmadan kayıt ve ödeme kapalı | Yönetim › Sayfalar |
| C | Tam yasal unvan, vergi no, adres, telefon, e-posta, WhatsApp numarası | Footer, fatura, iletişim | Yönetim › Ayarlar |
| D | Banka hesapları (IBAN) | Havale ekranı | Yönetim › Ayarlar |
| E | Gerçek kurs/etkinlik/paket/plan/kitap içeriği ve görselleri | Seed yalnız iskelet; stok görseller yer tutucu (atıf/lisans `docs/09`) | Yönetim |
| F | SMTP bilgileri | E-postalar (kayıt kodu, parola sıfırlama, siparişler) | `docs/13` Adım 8 |
| G | Zoom (S2S OAuth), WhatsApp (Meta onaylı şablon), Bunny/Vimeo anahtarları | İstenirse açılır; yokken manuel bağlantı / e-posta / YouTube ile çalışır | `docs/13` Adım 10 |
| H | Logo ve marka onayı | Şimdilik geçici wordmark | `x-ui.logo`, `public/favicon.svg`, `certificates/pdf.blade.php` |
| I | Turhost'ta cron PHP yolu ve `mod_rewrite` doğrulaması | İlk yüklemede `scripts/kontrol.php` ile | `docs/13` Adım 8 |
