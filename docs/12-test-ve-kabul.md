# 12 — Test ve kabul

## Otomatik testler (Pest)
- Birim/özellik: Money, kupon hesabı, sipariş durum geçişleri, erişim (kurs, abonelik bitişi), sertifika koşulları.
- Ödeme: Tiko callback imzası, idempotency, çift bildirim, tutar uyuşmazlığı, havale onayı.
- Eşzamanlılık (`@group mysql`): kontenjan, bekleme listesi, randevu çakışması.
- Yetki: her admin rotası için rol testi; öğrenci başka öğrencinin verisini göremez.
- Modül anahtarı: kapalı modülde rota 404, menü/sitemap bağlantısı yok.
- Ops: token, IP, rate limit, bakım modu istisnası.
- Demo verisine bağlı testler `travelTo` ile sabit tarihte. Tam paket tek başına çalıştırılır.

## Görsel kontrol
Her sayfa 1440 ve 390 px'de (`/tasarim-kontrol`); 390'da yatay taşma yok; konsol hatası yok.

## Canlıya çıkış kontrol listesi (staging yok, bu yüzden sıkı)
- [ ] `php artisan test` yeşil, `npm run build` hatasız, paket kontrol listesi tamam
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `OPS_TOKEN` yalnız kurulum süresince dolu; bitince `.env` boşaltıldı **ve** `bootstrap/cache/config.php` silindi; `/_ops/health` artık 404
- [ ] `/.env` adresi **403**
- [ ] Site bakım modunda yüklendi (`/_ops/down`), migration + seed + admin tamam, `/_ops/health` yeşil
- [ ] Cron iki satırı (8.3 yolu) çalışıyor; kuyruk tüketiliyor
- [ ] SMTP test e-postası (parola sıfırlama dahil) ulaştı; hata `failed_jobs`'a düşüyor
- [ ] Yasal metinler yayımlandı (kayıt/ödeme kilidi kalktı)
- [ ] Tiko: küçük tutarlı gerçek test ödemesi kullanıcı tarafından yapıldı, callback işlendi, erişim açıldı
- [ ] Havale akışı elle denendi
- [ ] Zoom randevusu ve WhatsApp şablon mesajı bir test kullanıcısıyla denendi
- [ ] Çerez bandı: reddedince analitik yüklenmiyor
- [ ] sitemap.xml, robots.txt, canonical, `noindex` YOK (staging olmadığı için canlı)
- [ ] Yedek (DB dökümü + dosyalar) alındı; geri alma planı hazır
- [ ] Mobil gerçek cihaz kontrolü (iOS/Android)

## Kabul sonuçları (2026-12-22, yerelde)
- **Otomatik:** 239 Pest testi yeşil (ops, katalog, kimlik, ödeme/callback/idempotency, kupon, erişim, kontenjan/bekleme listesi, randevu, abonelik, sertifika, moderasyon, yönetim, bildirim/zamanlama, güvenlik başlıkları, erişilebilirlik taraması, N+1 bütçesi) + 5 uçtan uca yolculuk (`AcceptanceTest`).
- **Paket:** Yöntem B paketi üretildi, çıkarılıp **üretim modunda** (APP_ENV=production, önbellekli) migrate + seed + 14 sayfa denendi: hepsi 200, kayıt yasal kilitte kapalı, robots doğru, `/_ops/health` yeşil, CSP başlığı var.
- **Tarayıcı:** gerçek tarayıcıda 375 px'de herkese açık ve öğrenci paneli sayfalarında yatay taşma yok, konsol hatası yok (CSP dahil), giriş akışı çalışıyor.
- **Henüz yapılmayanlar (dış bağımlı):** gerçek Tiko ödemesi, gerçek SMTP/WhatsApp/Zoom gönderimi, Turhost'ta `.htaccess`/cron doğrulaması, gerçek cihazda (iOS/Android) kontrol, MySQL üzerinde eşzamanlılık (`@group mysql`) testi.
