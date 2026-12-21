# 02 — Teknik mimari

## Stack
| Katman | Seçim | Not |
|---|---|---|
| Dil / çatı | PHP 8.3, Laravel 13 | Hosting 8.2'de kalırsa Laravel 12 |
| Veritabanı | MySQL 8 / MariaDB 10.6+ | `utf8mb4_unicode_ci` |
| Şablon | Blade + bileşenler | Masaüstü ve mobil tek görünüm |
| CSS / JS | Tailwind 4 (Vite, yerelde) + Alpine | Çıktı `public/build` pakete girer |
| Etkileşim | Livewire 4 | Admin listeleri, öğrenci paneli, sepet, yoklama, randevu |
| Kimlik | Fortify (headless) | Giriş, kayıt, parola sıfırlama, 6 haneli e-posta kodu |
| Yetki | spatie/laravel-permission | `ogrenci, egitmen, asistan, yonetici` |
| PDF | barryvdh/laravel-dompdf | Sertifika, bilet |
| QR | bacon/bacon-qr-code (SVG) | Imagick yok |
| Excel/CSV | openspout/openspout | Saf PHP |
| Yedek | ifsnop/mysqldump-php | `exec` gerektirmez |
| Test | Pest 4 | SQLite in-memory; kilit testleri `@group mysql` |
| Dil paketi | laravel-lang/common (dev) | Türkçe doğrulama metinleri |

Sürümleri kurulumda `composer require` ile güncel kararlıya sabitle.

## Paylaşımlı hosting kısıtları ve çözümleri
| Kısıt | Çözüm |
|---|---|
| SSH yok | `vendor/` ve `public/build` yerelde üretilir, pakete girer. Artisan işleri `/_ops/*` ile |
| Worker yok | `QUEUE_CONNECTION=database`; cron: her dakika `schedule:run` ve `queue:work --stop-when-empty --max-time=50` (PHP 8.3 yolu açık yazılır) |
| Redis yok | `CACHE_STORE=database`, `SESSION_DRIVER=database` |
| Symlink yok | Herkese açık yüklemeler `public/uploads` (`public_uploads` diski); gizli dosyalar `storage/app/private` + imzalı rota |
| `config:cache` yerelde üretilemez | Sunucuda `/_ops/optimize` |
| `Schedule::command()` çalışmaz | Sadece `Schedule::job()` / `Schedule::call()` |
| Video barındırma | Videolar hosting'e yüklenmez; `VideoProvider` |
| Giden e-posta limiti | Hosting SMTP; toplu bülten servisi açık konu |
| Bing/Yandex botlarına 406 | Hosting'e bildirilecek (Turhost) |

## Sunucu dizin yerleşimi (Yöntem B)
```
/home/KULLANICI/
├── morfikportal/        ← Laravel (public hariç), .env burada
└── public_html/         ← public/ içeriği (index.php yolları ../morfikportal'a bakar)
    ├── index.php  .htaccess  build/  uploads/
```
Yöntem A (document root `morfikportal/public`) paket betiğinde `DEPLOY_LAYOUT=a` ile üretilir. Hosting'de test edilince kesinleşir.

## Ops uç noktası (SSH yerine) — rsanal'dan kopyala/uyarla
`F:\Yazılımlar\rsanal\routes\ops.php` + ops controller + `ops_logs` tablosu.
- `/_ops/{migrate|optimize|optimize-clear|queue-restart|seed-required|make-admin|down|up|health}`
- Başlık `X-Ops-Token` + izinli IP (`OPS_ALLOWED_IPS`) + rate limit; sabit eylem listesi.
- Bakım modu istisnası (ödeme bildirimi ve ops açık kalır).
- `seed-required` = `ProductionSeeder`; `make-admin` = `morfik:make-admin` (yalnız siteden kayıtlı kullanıcıya rol verir).
- Her çağrı `ops_logs` + `storage/logs/ops.log`. Yayın bitince `OPS_TOKEN` boşaltılır.
- Staging olmadığı için `/_ops/health` ilk yüklemenin doğrulama adımıdır.

## Uygulama yapısı
```
app/Actions/    Checkout, Enrollment, Booking, Certificates, Subscriptions
app/Contracts/  PaymentGateway, VideoProvider, MeetingProvider, MessagingChannel, InvoiceProvider
app/Services/   Payment/{TikoGateway,BankTransferGateway,FakeGateway}
                Video/{Bunny,Vimeo,YouTube}Provider  Meeting/{Zoom,Manual}Provider
                Messaging/{WhatsAppCloud,Log}Channel  Invoice/NullInvoiceProvider
app/Enums/ Events/ Listeners/ Livewire/ Policies/ Support/(Money, Navigation, Modules)
routes/web.php ops.php admin/*.php panel/*.php
resources/views/ layouts/ components/ site/ panel/ admin/ auth/ checkout/ mail/ errors/
scripts/ build-package.ps1 .sh .php  kontrol.php
```

## rsanal'dan alınacak parçalar (`F:\Yazılımlar\rsanal`)
ops (routes+controller+log), `scripts/build-package.*`, `scripts/kontrol.php`, `App\Support\Navigation`, Site Metinleri (`text_overrides`, OverridingLoader, `texts-scan` komutu → `morfik:texts-scan`), modül anahtarları, `ProductionSeeder`/`DemoSeeder` kalıbı, `make-admin`, `server.php`. Kopyalarken `rsanal`/`PayTR` adlarını `morfik`/`Tiko` yap; PayTR kodunu alma.

## .env anahtarları
```
APP_NAME="Morfik Portal"  APP_URL=https://morfikportal.com  APP_TIMEZONE=Asia/Famagusta  APP_LOCALE=tr
DB_*  QUEUE_CONNECTION=database  CACHE_STORE=database  SESSION_DRIVER=database
MAIL_MAILER=log (ilk yükleme)  MAIL_HOST=...  MAIL_FROM_ADDRESS=...
TIKO_*  (anahtar adları docs/06'da Tiko dokümanı gelince netleşir)  TIKO_TEST_MODE=1
PAYMENT_DRIVER=fake
VIDEO_PROVIDER=bunny  BUNNY_LIBRARY_ID=  BUNNY_TOKEN_KEY=  VIMEO_TOKEN=
MEETING_DRIVER=manual  ZOOM_ACCOUNT_ID=  ZOOM_CLIENT_ID=  ZOOM_CLIENT_SECRET=
WHATSAPP_DRIVER=log  WHATSAPP_PHONE_ID=  WHATSAPP_TOKEN=
INVOICE_DRIVER=null
OPS_TOKEN=  OPS_ALLOWED_IPS=
```

## Saat dilimi notu (KKTC)
`APP_TIMEZONE=Asia/Famagusta`; Laravel zaman damgalarını uygulama saat diliminde (Famagusta) yazar ve okur. Hosting sunucu saati farklı olabilir; cron zamanlamaları bu yüzden uygulama saat dilimine göre kodda tanımlanır. Etkinlik ve randevu saatleri Famagusta saatidir. KKTC ve Türkiye yaz saati kuralları ayrışabilir; tz veritabanı güncel olmalı.

## Güvenlik
HTTPS zorunlu; giriş ve parola sıfırlamada rate limit; admin rotalarında rol + Policy; ödeme bildirim rotası CSRF dışı ama imza doğrulamalı; yüklemelerde MIME/boyut doğrulama ve `public/uploads/.htaccess` ile PHP kapalı; KVKK onay kayıtları `consents`; log'da kart verisi yok.
