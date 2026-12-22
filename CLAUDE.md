# CLAUDE.md — morfikportal.com (Morfik Portal) yeni site

Bu dosya Claude Code'un bu repoda her oturumda okuduğu proje kurallarıdır. Ayrıntılar `docs/` altındadır; bir işe başlamadan önce ilgili dokümanı oku.

## Proje tek cümlede
Morfik Portal, online kurs, yüz yüze etkinlik, danışmanlık ve abonelik satan; öğrenci paneli ve yönetim paneli olan Türkçe bir eğitim platformudur. Mağazada dijital ürün (kitaplar yalnız e-kitap) ve kargolu fiziksel ürün de satılır (22.12.2026 kararı, kurallar `docs/ilerleme.md` › Mağaza).

## Değişmez kararlar
- **Altyapı:** Laravel 13 (PHP 8.3) + MySQL/MariaDB. Hosting Turhost, PHP 8.3. Hosting PHP 8.2'ye düşerse Laravel 12.
- **Barındırma:** Paylaşımlı Linux hosting, cPanel, **SSH YOK**. Sunucuda composer, npm, artisan çalışmaz. Her şey yerelde derlenir, `.tar.gz`/zip ile yüklenir (`docs/08`).
  - Redis, Supervisor, Node süreci, WebSocket, symlink (`storage:link`) varsayma.
  - Kuyruk: `database` + cPanel cron. Cache/session: `database` veya `file`.
  - Sadece saf PHP paketleri (GD var, Imagick yok). `exec`/`proc_open`/`symlink` kapalı olabilir.
  - Zamanlanmış görevler `Schedule::job()` / `Schedule::call()` ile yazılır, `Schedule::command()` kullanılmaz.
- **Dizin yerleşimi:** Yöntem B (uygulama `~/morfikportal`, `public/` içeriği `public_html`), kök dizin. Paket betiği `DEPLOY_LAYOUT=a|b` destekler.
- **Staging YOK.** Test yerelde yapılır, paket doğrudan canlı alan adına gider. Bu yüzden ilk yükleme kontrol listesi sıkıdır (`docs/12`): ilk yüklemede site bakım modunda, `MAIL_MAILER=log`, kayıt/ödeme kapalı, `.env` 403 kontrolü.
- **Ön yüz:** Blade + Tailwind (Vite, yerelde) + Alpine. Etkileşimli panellerde Livewire. SPA/Inertia/React yok.
- **Kimlik:** Fortify (headless) + Blade ekranları. Roller: spatie/laravel-permission → `ogrenci`, `egitmen`, `asistan`, `yonetici` (+ ziyaretçi).
- **Ödeme:** Tiko + havale/EFT (admin onayı). Ödeme canlı modu onaysız açılmaz. Tiko API ayrıntıları `docs/06`'da "doğrulanacak" işaretlidir.
- **Dil:** Arayüz yalnızca Türkçe (çok dilli altyapı kurma). Kod, tablo, kolon adları İngilizce. URL'ler Türkçe ve ASCII.
- **Para:** TRY, veritabanında kuruş (integer), KDV dahil. Ekranda `₺39.995`.
- **Saat dilimi:** `Asia/Famagusta` (KKTC). Tarih biçimi `26.10.2026`. Sunucu saati farklı olabilir; zamanlamalar uygulama saatine göre kodda tanımlanır (`docs/02`).
- **Satıcı:** Morfik Portal (tam yasal unvan sonra girilecek; ayar olarak tutulur, koda gömülmez).
- **Modül anahtarları:** sertifika, randevu, kontenjan, üyelik sayfası hepsi tek anahtarla kapanır (`config/morfik.php` + ayarlar). Hepsi ilk sürümde AÇIK. Kapalı modülde rota 404, menü/footer/sitemap bağlantısı kalkar.
- **Site Metinleri:** tüm sabit metinler baştan `__()` ile sarılır; Yönetim › Site Metinleri'nden değiştirilebilir (`text_overrides`). Faz 1'den itibaren uygula, sonradan sarmaya kalma.
- **Veri taşıma yok:** site sıfırdan başlıyor. Eski siteden içe aktarma ve 301 yönlendirme kapsam dışı.

## Tasarım = kaynak gerçek
- Tasarım hazır DEĞİL, Faz 1'de sıfırdan yapılır: önce yön önerisi ve token'lar kullanıcıya gösterilir, onaylanınca `design/` altına kaydedilir.
- Jenerik "AI görünümü" yapma: koyu zemin + gradyan + glow + hap düğmeler yok. Markaya özgün, açık ve sade.
- Masaüstü (1440) ve mobil (390) → TEK responsive Blade görünümü; ayrı mobil site yok.
- Renkler `docs/07` token'larından; inline renk yazma.
- `[Köşeli parantezli]` metinler yer tutucu: koda gömme, panelden düzenlenebilir içerik veya seed yap.
- Her sayfa 1440 ve 390 px'de ekran görüntüsüyle kontrol edilir; 390'da yatay taşma olmamalı (`/tasarim-kontrol`).

## Çalışma şekli
1. İşler `docs/10-yol-haritasi.md` fazlarıyla, `/faz <numara>` ile yapılır.
2. Faza başlamadan önce kapsamı, `docs/11-acik-konular.md` ve `docs/ilerleme.md`'yi oku. Açık konu engellerse varsayımla ilerle, varsayımı `docs/ilerleme.md`'ye yaz.
3. Her faz sonunda: `php artisan test` yeşil, `npm run build` hatasız, `docs/ilerleme.md` güncel, commit.
4. "Tüm fazları sırayla yap" denirse fazlar arasında onay bekleme; soruları biriktir, en sonda tek liste hâlinde sor.
5. Tam test paketini tek başına çalıştır (paralel ajan varken bakım modu testleri birbirini bozar). Demo verisine bağlı testleri `travelTo` ile sabit tarihe bağla. Kilit/eşzamanlılık testleri `@group mysql`.
6. **Onay almadan asla:** push, canlı sunucuya yükleme, canlı veritabanında işlem, ödeme canlı modunu açma, gerçek e-posta/SMS/WhatsApp gönderimi, Zoom'da gerçek toplantı oluşturma.

## Kod kuralları
- İş mantığı `app/Actions` veya `app/Services`; controller ince.
- Durumlar PHP backed enum. Her form FormRequest, yetki Policy/Gate.
- Dış servisler interface arkasında, yerelde sahte sürücü: `PaymentGateway` (Tiko/Fake/Havale), `VideoProvider` (Bunny/Vimeo/YouTube), `MeetingProvider` (Zoom/Manual), `MessagingChannel` (WhatsApp/Sms/Log), `InvoiceProvider` (Null; e-Arşiv ilk sürümde yok).
- Migration'lar geri alınabilir. Seed verisi `database/seeders/data/*.json`dan. `ProductionSeeder` idempotent (`updateOrCreate`).
- Testler Pest. Ödeme callback'i, kupon, erişim, kontenjan ve randevu çakışması mutlaka testli.
- Tüm bildirimler (parola sıfırlama dahil) kuyruğa alınır; SMTP hatası kullanıcıya 500 göstermez.
- Gizli bilgiler sadece `.env`. `.env`, `deploy/` git'e girmez.
- Türkçe karakterli yol (`Yazılımlar`) nedeniyle yerel sunucu: `php -S 127.0.0.1:8196 server.php` (launch.json'a `powershell -Command` yazma).

## Sık komutlar (yerelde)
`composer install` · `npm install` · `npm run dev` / `npm run build` · `php artisan migrate --seed` · `php artisan test` · paket: `/paket b`

## Dokümanlar
`docs/01` proje özeti · `02` teknik mimari · `03` veritabanı · `04` sayfa/rota haritası · `05` iş kuralları · `06` ödeme (Tiko) · `07` tasarım sistemi · `08` cPanel yayın · `09` içerik ve veri · `10` yol haritası · `11` açık konular · `12` test ve kabul · `13` adım adım yayın (Faz 14'te yazılır) · `ilerleme.md` günlük.
