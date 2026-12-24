# İlerleme günlüğü

Claude Code her faz sonunda buraya yapılanları, varsayımları ve kalan işleri ekler.

## Başlangıç paketi (2026-12-22)
Yapıldı: `CLAUDE.md`, `README.md`, `.gitignore`, `.claude/commands/{faz,tasarim-kontrol,paket}.md`, `docs/01–12`, `design/` ve `data/seed/` iskeleti.

Kullanıcı kararları: Morfik Portal / morfikportal.com; satılanlar: online kurs, yüz yüze etkinlik, danışmanlık, abonelik; kitap tanıtım; ödeme Tiko + havale; saat dilimi Asia/Famagusta; TRY; yalnız Türkçe; port 8196; Turhost, PHP 8.3, Yöntem B; roller rsanal ile aynı; erişim kuralları önerildiği gibi; tüm modüller açık; tasarım sıfırdan; veri taşıma yok; staging yok; yasal metinleri kullanıcı hazırlıyor; video (Bunny/Vimeo/YouTube), Zoom, WhatsApp gerekli; e-Arşiv gerekmiyor.

Varsayımlar: kitaplar satılmaz; Tiko API'si bilinmiyor (`docs/06`'da işaretli), Faz 5 öncesi doküman istenecek; yasal unvan yer tutucu.

Sıradaki: `/faz 0`.

## Faz 0 — Kurulum ve yayın hattı (2026-12-22)
Yapıldı:
- Laravel 13.48 iskeleti; paketler: fortify, livewire 4, spatie/permission 8, dompdf, bacon-qr-code, openspout, mysqldump-php; dev: pest 4, laravel-lang/common (tr eklendi). `composer.json` platform php 8.3.0 sabit (yerelde PHP 8.5 var; Symfony 8.2 gibi 8.4+ paketler sızmasın).
- `config/morfik.php` (modül anahtarları hepsi açık, ayar varsayılanları, ödeme/video/Zoom/WhatsApp sürücü ayarları), `.env.example`, `.env.production.example` (bakım modunda, `MAIL_MAILER=log`, `PAYMENT_DRIVER=fake`).
- Saat dilimi `Asia/Famagusta`, dil `tr`, `public_uploads` diski, `ops` log kanalı.
- Ops uç noktası rsanal'dan uyarlandı: `/_ops/{migrate|optimize|optimize-clear|queue-restart|seed-required|make-admin|down|up|health}`, `ops_logs`, token + IP + rate limit, bakım modu istisnası. `morfik:make-admin`.
- `feature()` / `setting()` yardımcıları (yönetim ayarı config'i ezer), `feature` middleware.
- Site Metinleri altyapısı: `text_overrides`, `OverridingLoader`, `morfik:texts-scan` (`lang/site-texts.json`). Yönetim ekranı Faz 11'de.
- `scripts/build-package.{php,ps1,sh}` (A/B yerleşim), `scripts/kontrol.php`, `server.php`. `.gitattributes` export-ignore ile docs/design/tests/CLAUDE.md pakete girmez.
- Roller (`RoleSeeder`), `ProductionSeeder` (roller + ayarlar, idempotent). "Çok yakında yayında." geçici ana sayfa.
- Google Fonts/Bunny font eklentisi kaldırıldı (dış istek yok); font Faz 1'de.
- Testler: 26 test yeşil (ops, modül anahtarı, Site Metinleri, Money). `npm run build` temiz.

Varsayımlar / notlar:
- Fortify yalnız kuruldu; yapılandırma ve ekranlar Faz 4'te.
- Laravel zaman damgalarını uygulama saat diliminde (Famagusta) yazar; docs/02'deki "DB UTC" ifadesi düzeltildi.
- Yerel `.env` SQLite kullanıyor (Laragon MySQL gerekirse `.env.example`'daki mysql ayarlarını açın, `morfikportal` veritabanını oluşturun).
- `Navigation` sınıfı Faz 1'de menüler belli olunca yazılacak. Güvenlik başlıklarına Tiko alan adı Faz 5'te eklenecek.

Kalan: yok. Sıradaki: `/faz 1` (tasarım yönü önerisi, onayınız gerekir).

## Faz 1 — Tasarım sistemi ve site iskeleti
Yön kullanıcıyla seçildi: kâğıt + derin yeşil (docs/07). Yapıldı: token'lar (`app.css`), `ui` bileşenleri (button, input, textarea, select, checkbox, label, badge, card, alert, modal, accordion, price, progress, empty, breadcrumb, logo), `layouts/{base,site,panel,admin,auth,icon}`, `Navigation` (modül ve role göre süzgeçli site/footer/mobil sekme/panel/admin menüleri), hata sayfaları (403/404/419/429/500/503, bağımsız layout), geçici ana sayfa, `/_tasarim` galerisi (yalnız local/testing). 33 test yeşil.
Notlar: Alpine, Livewire ile geliyor (`@livewireScripts` her layout'ta; collapse/focus eklentileri dahil). Ekran görüntüleri `design/screens`'e kaydedilmedi; galeri sayfası ve token'lar kaynak. 1024 px'de menü sığmadığı için masaüstü menü `xl` eşiğine alındı; 375 px'de yatay taşma yok. `x-ui.button` ile `hidden` sınıfı çakışıyor (display sırası): gizlemeyi sarmalayıcıyla yap.

## Faz 2 — Veri modeli ve seed
Yapıldı: 5 migration (kullanıcı profili; katalog; satış; erişim ve randevu; içerik), 43 model, 21 backed enum (Türkçe `label()` ve `options()`), polimorfik satın alınabilir takma adları (`course_session`, `consulting_package`, `subscription_plan`, `course`), factory'ler (category, course, lesson, course_session, consulting_package, subscription_plan, coupon, order), `ContentSeeder` (kategori, yasal sayfa iskeleti [hepsi taslak], SSS, ana sayfa blokları; idempotent), `ProductionSeeder` (roller + ayarlar + içerik), `DemoSeeder` (yalnız yerel: 4 rolde demo kullanıcı `*@demo.test`, parola `password`; online kurs, atölye + 2 oturum, danışmanlık paketi + müsaitlik, planlar, kupon `HOSGELDIN10`, 6 sipariş senaryosu). 40 test yeşil.
Kararlar/varsayımlar: Seed verisinin tek kaynağı `database/seeders/data` (data/seed kaldırıldı). Etkinlik satışı `course_session` bazında; erişim kaydı (`enrollments`) kurs bazında. Modeller `$guarded = []` kullanıyor; toplu atama güvenliği FormRequest ile sağlanır (Faz 3+). Kontenjan sayımı `tickets` (iptal hariç) üzerinden; kilitli düşüm Faz 8'de.

## Faz 3 — Herkese açık sayfalar
Yapıldı: ana sayfa (veritabanındaki `home_blocks` sırasıyla 9 blok), eğitim listesi (arama, kategori, sıralama, sayfalama), kurs detayı (müfredat akordeonu, önizleme rozeti, yorumlar, sticky satın alma kartı), etkinlik listesi (yaklaşan/geçmiş) ve detayı (oturum seçimi, kontenjan rozeti, bekleme listesi bağlantısı), danışmanlık, üyelik, kitaplar (yalnız tanıtım), hakkımızda, SSS, yasal metin sayfaları (taslakken "henüz yayımlanmadı" uyarısı ve noindex), sertifika doğrulama, iletişim formu (FormRequest, bal tuzağı, KVKK onayı, throttle), bülten, çerez bandı + tercih penceresi (`mp_consent` çerezi + `consents` kaydı; analitik betik yalnız onay ve GA4 kimliği varsa), SEO meta/OG/canonical, JSON-LD (Organization, Course, Event, FAQPage), dinamik `sitemap.xml` ve `robots.txt` (üretim dışında tümüne Disallow). 65 test yeşil.
Notlar: Sepete ekle formları `/sepet/ekle`'ye POST eder (Faz 5'te yazılır). Bekleme listesi formu `/etkinlikler/oturum/{id}/bekleme-listesi` (Faz 8). Bu rotalar henüz yok, formlar gösteriliyor. `GA4` kimliği yönetim › Ayarlar'dan `analytics.ga4_id` olarak girilecek (Faz 11). Ana sayfada gerçek içerik yokken boş bloklar gizlenir.

## Faz 4 — Kimlik ve üyelik
Yapıldı: Fortify (headless) Türkçe yollarla (`/giris`, `/kayit`, `/cikis`, `/sifremi-unuttum`, `/sifre-sifirla`, `/panel/hesabim/profil|sifre`); Blade ekranları; kayıt (ad, e-posta, telefon, parola kuralı: 8+ harf ve rakam; KVKK zorunlu, ETK isteğe bağlı → `consents` kaydı; öğrenci rolü); 6 haneli e-posta kodu (hash'li, 15 dk, 5 hatalı denemede kilit, 60 sn yeniden gönderim sınırı, kuyruklu e-posta); parola sıfırlama e-postası kuyruğa alındı (`QueuedResetPassword`); giriş rate limit (5/dk), role göre yönlendirme (yönetim rolleri `/yonetim`, öğrenci `/panel`), son giriş zamanı; Hesabım (profil, e-posta değişince yeniden doğrulama, parola, ETK izni); `Legal` kilidi: KVKK ve gizlilik yayımlanmadıkça kayıt kapalı; `verified` ara katmanı `/eposta-dogrula`'ya yönlendirir. 75 test yeşil.
Notlar: Fortify `paths` ayarında noktalı rota adları iç içe dizi olmak zorunda (aksi hâlde varsayılan İngilizce yollara düşer). İki faktörlü doğrulama ve passkey kapalı (kapsam dışı). Yerelde DemoSeeder yasal metinleri yayımlar; canlıda kullanıcı yayımlayana kadar kayıt/ödeme kapalı.

## Faz 5 — Sepet, kupon, sipariş, ödeme
Yapıldı: `CartManager` (misafir `mp_cart` çerezi / üye sepeti, girişte birleştirme, satın alınabilirlik kuralları: yayın durumu, tür, mükerrer sahiplik, kontenjan), `CartSummary`, `CouponService` (yüzde/sabit, kapsam tümü/kurs/kategori, minimum tutar, süre, toplam ve kişi başı limit; integer kuruş; indirim kapsam tutarını aşamaz), `PlaceOrder` (fiyatlar yeniden hesaplanır, `MP-1001…` numara, havale 3 gün / kart 30 dk son kullanma), `PaymentGateway` arayüzü + `FakeGateway` (imzalı sahte ödeme ekranı) + `TikoGateway` (BİLEREK çalışmaz, docs/06), idempotent callback `POST /odeme/bildirim` (CSRF ve bakım modu dışı, imza zorunlu), `CompleteOrder` (kilitli transaction: ödeme kaydı `unique(provider, reference)`, sipariş paid, teslim: online kurs → erişim, oturum → bilet + kurs erişimi, danışmanlık → kredi, abonelik → süre [bitmeden yenilemede kalan süreye eklenir], kupon kullanımı, `OrderPaid` olayı), `ApproveBankTransfer` (havale onay/ret), dekont yükleme (private disk), ekranlar: sepet, ödeme, havale, sonuç, yerel sahte ödeme. Yasal metinler yayımlanmadan ödeme kapalı. 92 test yeşil.
Notlar: Tiko ayrıntıları gelene kadar canlıda `PAYMENT_DRIVER=fake` kalmalı (yoksa ödeme alınamaz, bildirimler 400 döner). Ödeme anında kontenjan dolmuşsa bilet yine verilir ve kalem `meta.overbooked` ile işaretlenir (yönetim Faz 11'de uyarır). Callback adresi: `/odeme/bildirim` (Tiko panelinde bildirim URL'si olarak bu girilecek). Sepet çerezi `mp_cart` şifrelenmez (rastgele UUID).

## Faz 6 — Öğrenci paneli ve ders izleme
Yapıldı: `CourseAccess` (aktif erişim kaydı veya kapsayan aktif abonelik; biten/iptal erişim göremez), Eğitimlerim (ilerleme çubuğu), kurs oynatıcı (bölüm/ders listesi, ilk bitmemiş ders, ders tamamlama, konum kaydı, ek dosya listesi), `VideoProvider` arayüzü + Bunny (imzalı gömme: sha256 token + süre), Vimeo (gizli bağlantı hash'i), YouTube (nocookie) + fake; dersin kendi sağlayıcısı yoksa `VIDEO_PROVIDER` varsayılanı, tek seçimli sınav (cevapsız yanlış sayılır, geçme notu, tüm denemeler saklanır), kurs tamamlama (tüm dersler + tüm sınavlar geçildi → `enrollments.completed_at`), herkese açık önizleme dersi (`/egitimler/{slug}/onizleme/{ders}`), Siparişlerim. 102 test yeşil.
Notlar: Panel Livewire yerine düz Blade + küçük istekler ile yazıldı (daha az hosting riski); gerek görülürse sonra Livewire'a taşınır. Ek dosya (PDF) indirme imzalı rotası Faz 7'de dosya yükleme ile birlikte. Soru-Cevap ve yorum yazma Faz 10'da.

## Faz 7 — Yönetim: kurs listesi, oluşturucu, müfredat, sınav
Yapıldı: `routes/admin.php` (`/yonetim`, giriş + doğrulanmış e-posta + rol), `CoursePolicy` (yönetici hepsi; eğitmen yalnız kendi kursları, silemez; asistan düzenleyemez), kurs listesi (arama, durum süzgeci, eğitmen yalnız kendininkini görür), oluştur/düzenle (TL girişi → kuruş, Türkçe karakterli benzersiz slug, SEO alanları, kapak yükleme [GD ile 1600 px'e küçültme], yayınlayınca `published_at`, soft delete), HTML temizleyici (`Html::clean`: izinli etiketler, olay öznitelikleri ve `javascript:` kaldırılır), müfredat (bölüm/ders CRUD, ↑↓ sıralama, video sağlayıcı/kimlik, önizleme işareti, ek dosya yükleme [private disk, yetki denetimli indirme]), sınav oluşturucu (soru + seçenekler, doğru seçenek zorunlu, geçme notu). Etkinlikler aynı denetleyiciyle `/yonetim/etkinlikler` altında (Faz 8'de oturum sekmesi eklenir). 116 test yeşil.
Notlar: Yönetim formları Livewire yerine düz Blade (hosting riski daha düşük). `DashboardController` geçici; Faz 11'de kartlar eklenir. Rota `type` varsayılanı Laravel'de `RouteRegistrar::defaults` olmadığı için her rotaya `->defaults('type', …)` ile verildi.

## Faz 8 — Yüz yüze etkinlikler
Yapıldı: yönetimde "Oturumlar" sekmesi (oturum ekle/düzenle/iptal, kontenjan, oturum fiyatı, satılan/bekleyen sayıları; biletli oturum silinmez iptal edilir), katılımcı listesi + CSV (openspout), yoklama (listeden giriş / geri al; bilet QR'ı okutulunca açılan `/yonetim/bilet/{kod}` sayfası ile giriş), bilet iptali, öğrenci "Biletlerim" (QR SVG [bacon-qr-code], takvime ekle `.ics`, bekleme listem), bekleme listesi (`WaitlistService`: katıl/ayrıl, yer açılınca sıradakine 24 saat teklif, teklif süresince yer başkasına satılmaz, süresi dolan teklif sıradakine geçer [`expireOffers`, zamanlama Faz 12], satın alınca "dönüştü"), kontenjan artınca bekleyene teklif. Yetki: asistan yoklama alır ama oturum/bilet iptal edemez; eğitmen yalnız kendi etkinliğinde. 130 test yeşil.
Notlar: Kontenjan yarışı (aynı anda ödeme) için `lockForUpdate` ve `meta.overbooked` işareti var; gerçek MySQL eşzamanlılık testi (`@group mysql`) hâlâ yazılmadı, yerelde MySQL olmadığı için SQLite'ta anlamsız. QR içeriği oturum açmış görevlinin açacağı adrestir (`/yonetim/bilet/{kod}`); kod tek başına giriş yetkisi vermez.

## Faz 9 — Danışmanlık randevuları
Yapıldı: `AvailabilityService` (haftalık kurallar + gün istisnaları [tüm gün kapalı, saat aralığı kapalı, ek mesai] − mevcut randevular − geçmiş/12 saatten yakın saatler; paket süresine sığmayan saat çıkmaz), `BookAppointment` (kilitli transaction ile hak düşümü, hak/süre/sahiplik denetimi, toplantı oluşturma), `CancelAppointment` (24 saat öncesi iade, sonrası hak yanar, yönetici iptali zorla iade eder, hak toplamı aşılmaz), çift kayıt koruması: `appointments.slot_key` (aktif randevuda dolu, iptalde null; unique) — iptal edilen saat yeniden alınabilir, `MeetingProvider` + `ZoomMeetingProvider` (Server-to-Server OAuth, token önbelleği, toplantı oluştur/sil; hata randevuyu bozmaz) + `ManualMeetingProvider` (ayarlardaki varsayılan bağlantı), bağlantı başlamadan 15 dk önce görünür, öğrenci Randevularım (hak listesi, gün/saat seçimi, randevu alma, iptal), yönetim Danışmanlık (randevu durumu/bağlantı/not/iptal; paket CRUD [satılmış paket silinmez pasife alınır]; müsaitlik kuralları ve istisnalar; eğitmen yalnız kendi müsaitliği ve randevuları). 145 test yeşil.
Notlar: Zoom canlı çağrısı hiç yapılmadı (testler `Http::fake`); gerçek anahtarlarla ilk denemeyi kullanıcı yapmalı. `slot_key` için migration doğrudan düzenlendi (henüz yayına çıkılmadığı için). Hatırlatma e-posta/WhatsApp'ı Faz 12'de.

## Faz 10 — Abonelik, kupon, sertifika, moderasyon
Yapıldı: sertifika (`IssueCertificate` idempotent, `MP-YYYY-000001` numara, kurs tamamlanınca [tüm ders + sınav] ve etkinlikte yoklama alınınca otomatik; elle verme; PDF [dompdf, A4 yatay, DejaVu Sans, doğrulama QR'ı] ilk indirmede üretilip private diskte saklanır; öğrenci "Sertifikalarım" ve yönetim "Sertifikalar" [ara, indir, yalnız yönetici iptal]), abonelik (yönetimde plan CRUD + kapsanan kurslar, abone listesi, gün ekle/sonlandır; öğrenci "Aboneliğim": iptal = yenilenmez, süre sonuna kadar erişim sürer; satılmış plan silinmez pasife alınır), kupon yönetimi (kod doğrulama, % 1–100, TL → kuruş, kapsam kurs/kategori, limitler, tarih; kullanılmış kupon silinmez), yorum (tek yorum/kurs, güncellenince yeniden onay bekler) ve Soru-Cevap (yalnız erişimi olan öğrenci yazar; moderasyon; yanıtlanınca otomatik yayın; eğitmen yalnız kendi kursunu görür). 156 test yeşil.
Notlar: PDF içeriği sadeleştirilmiş tek şablon; marka logosu gelince `certificates/pdf.blade.php` güncellenir. Abonelik otomatik tahsilat yapmaz; yenileme yeni satın almadır (süre bitmeden alınırsa kalan süreye eklenir).

## Faz 11 — Yönetim: gösterge paneli, siparişler, öğrenciler, site yönetimi
Yapıldı: gösterge paneli (ciro bugün/30 gün, bekleyen havale, öğrenci, yeni mesaj, bekleyen yorum/soru, yaklaşan oturum doluluğu, son siparişler, fazla satış uyarısı; eğitmen yalnız kendi kartlarını görür), Siparişler (arama, durum/yöntem/tarih süzgeci, CSV, detay, havale onay/ret, bekleyen iptali, **iade**: `RefundOrder` erişimi iptal eder, bileti iptal edip bekleyene yer teklif eder, kullanılmayan danışmanlık hakkını sıfırlar, aboneliği bitirir; kart iadesi sağlayıcıdan denenir, olmazsa "elle iade" uyarısı), dekont indirme, Öğrenciler (arama, detay: erişim/sipariş/bilet/hak/abonelik/sertifika, elle erişim ver/kaldır, CSV), Ana Sayfa Blokları (başlık, JSON ayar, aç/kapat, sırala), Sayfalar (yasal metin yer tutucuyla yayımlanamaz; yayımlanmış yasal metin değişince sürüm artar), Site Metinleri (dizindeki metinleri değiştir/geri al), Raporlar (ciro, günlük, ürün türü, yöntem, en çok satan, kupon), Mesajlar (iletişim formu gelen kutusu, bülten abonesi CSV), Ayarlar (site/şirket/iletişim/sosyal/banka hesapları/randevu kuralları/analitik/modül anahtarları; gizli anahtarlar yalnız .env). 170 test yeşil.
Notlar: Modül anahtarları artık yönetimden de kapanır (`settings.features.*` config'i ezer). Ayarlar formunda iç içe alan adları (`site[name]`) hata durumunda eski değeri geri doldurmaz (hata üstte gösterilir).

## Faz 12 — Bildirimler, zamanlanmış görevler, yedek, health
Yapıldı: tek sınıflı kuyruklu `Transactional` bildirimi (e-posta her zaman; WhatsApp yalnız telefon + ETK/açık rıza izni + Meta'da onaylı şablon adı ayarlarda `whatsapp.templates.<anahtar>` tanımlıysa), `Notifier` (olay → bildirim: sipariş ödendi, havale bilgileri, randevu alındı/hatırlatma, etkinlik hatırlatma, bekleme teklifi, abonelik bitiyor/bitti, sertifika hazır, iletişim mesajı → yönetim e-postası), `MessagingChannel` (`WhatsAppCloudChannel` Meta Cloud API şablon mesajı; `LogMessagingChannel` varsayılan), tüm gönderimler `notification_logs`'a yazılır, zamanlanmış görevler (`routes/console.php`, yalnız `Schedule::call`; saat dilimi Asia/Famagusta): heartbeat (dakikada; `/_ops/health` cron_ok), süresi geçen siparişleri iptal (5 dk), bekleme ttekliflerini kapat (5 dk), randevu hatırlatma (15 dk; 24 saat kala bir kez), etkinlik hatırlatma (saatlik; 24 saat kala bir kez), abonelik kapatma + 3 gün kala uyarı (saatlik; yenilenen için "bitti" yok), haftalık veritabanı yedeği (mysqldump-php, gz, son 4 kopya). Hatırlatmalar önce işaretlenip sonra kuyruğa alınır (çift gönderim olmaz). 187 test yeşil.
Hata düzeltildi: `User` modelinde `phone` toplu atamaya kapalıydı, kayıtta telefon kaydedilmiyordu (artık kaydediliyor, testli).
Notlar: Gerçek e-posta/WhatsApp gönderimi hiç yapılmadı (testler `Notification::fake`/`Http::fake`). Canlıda ilk yükleme `MAIL_MAILER=log` ile başlar; SMTP açılınca e-postalar gider. WhatsApp için Meta'da şablon onayı ve `.env`'de `WHATSAPP_DRIVER=cloud`, `WHATSAPP_PHONE_ID`, `WHATSAPP_TOKEN` gerekir; şablon adları Yönetim › Ayarlar'a değil henüz bir forma bağlı DEĞİL (settings `whatsapp.templates` anahtarı; Faz 13'te forma eklenecek). Yedek yalnız MySQL'de çalışır.

## Faz 13 — Güvenlik, performans, erişilebilirlik, SEO
Yapıldı: CSP (satır içi betik/`unsafe-eval` Alpine ve Livewire için gerekli; üçüncü taraf betik/çerçeve/form hedefleri listeyle sınırlı; Tiko alan adı `CSP_EXTRA_FRAME`/`CSP_EXTRA_FORM` ile eklenir; `public/hot` varken kapalı), HSTS (canlı+HTTPS), `Cross-Origin-Opener-Policy`, kayıt/parola sıfırlama POST'larında IP başına dakikada 6 sınır, **N+1 denetimi** (`Model::preventLazyLoading` geliştirme/testte açık, canlıda kapalı; bulunan 5 gerçek N+1 giderildi: sepet özeti, ödeme teslimi, etkinlik sayfası, oynatıcı ekleri), sorgu bütçesi testleri, erişilebilirlik: renk kontrastı WCAG AA (accent/uyarı/başarı/WhatsApp renkleri koyulaştırıldı), tüm form alanları etiketli, yinelenen `id` yok (bileşenler otomatik benzersiz id üretir), tek `h1`, `lang="tr"`, `alt`, adsız bağlantı/düğme yok (36 sayfa otomatik taranıyor), WhatsApp şablon adları Ayarlar formunda, sayfa başlık/canonical/OG testi. 231 test yeşil.
Notlar: 301 yönlendirme ve içe aktarma kapsam dışı (kararlaştırıldı). Gerçek tarayıcıda gezinti Faz 14 kabul turunda.

## Faz 14 — Uçtan uca kabul, yayın paketi, yayın talimatı
Yapıldı: 5 uçtan uca kabul yolculuğu (`AcceptanceTest`: ziyaretçi→kayıt→e-posta kodu→kuponlu satın alma→izleme→sınav→sertifika PDF→doğrulama; etkinlik bileti→QR→giriş→katılım sertifikası; danışmanlık paketi→randevu→iptal→iade→başkasının alması; havale→dekont→onay + abonelikle erişim; yönetici kurs oluşturup yayımlar→sitede görünür→satılır), yayın paketi üretildi ve **çıkarılıp üretim modunda çalıştırılarak** denendi (migrate, seed, optimize, 14 sayfa 200, kayıt kilidi, robots, health, CSP), `docs/13` adım adım yayın rehberi, Yönetim Kılavuzu (`docs/kilavuz/yonetim-kilavuzu.{md,pdf}`, `php artisan morfik:kilavuz`), gerçek tarayıcıda 375 px taşma/konsol taraması. 239 test yeşil.
Yayın rehberini yazarken bulunup düzeltilen iki açık: (1) yasal metinler yayımlanmadan kayıt kapalı olduğundan canlıda ilk yönetici hesabı açılamıyordu → `make-admin` artık `OPS_ADMIN_PASSWORD` ile hesabı oluşturur; (2) bakım modunda yönetici de panele giremiyordu → `down`, `OPS_MAINTENANCE_SECRET` ile gizli giriş adresi tanımlar. Ayrıca config önbelleği `.env` değişikliğini dondurduğu için kurulum sonrası `bootstrap/cache/config.php` silme adımı rehbere eklendi.
Kalan (dış bağımlı): `docs/11` "Faz 14 sonrası" tablosu.

## Ana sayfa zenginleştirme + demo katalog (Faz 14 sonrası)
Yapıldı: ana sayfada fotoğraflı otomatik kayan **hero slider** (4 slayt, 6,5 sn; fareyle/odakla duraklar, `prefers-reduced-motion`'da otomatik geçiş yok, ok + nokta kontrolleri, `aria` carousel; slaytlar Yönetim › Ana Sayfa Blokları'nda `slides` JSON'u; modül kapalıysa ilgili slayt gizlenir), yeni bloklar: **avantajlar** (modül anahtarına uyar), **kategoriler**, **nasıl çalışır**. Yalnız yerel `DemoCatalogSeeder`: 4 kategori, 8 online kurs (bölüm/ders/önizleme), 3 yüz yüze etkinlik (çok oturumlu; biri dolu → bekleme listesi, biri "az yer kaldı"), 2 ek danışmanlık paketi, 4 kitap, 8 öğrenci ve onaylı yorumlar, ek SSS, ana sayfa yer tutucu metinleri örnek metinle dolu. Canlı pakette yalnız iskelet ve yer tutucu kalır. 241 test yeşil.

## Logo ve kategori görselleri
Yapıldı: marka logosu (`design/logo/morfikportal-dengeli-logo.png`) şeffaf zeminli üç varyanta çevrildi (`public/img/logo-{full,compact,icon}.png`, kapıdan açılan simge + "morfik.portal" + "Kendine yeni bir kapı aç." sloganı), üst menü/alt bilgi/panel/yönetim/giriş ekranları/hata sayfaları logoyu kullanıyor, favicon ve apple-touch-icon logo simgesinden üretildi, varsayılan OG görseli ve site sloganı eklendi, sertifika PDF'inde logo var. Kategorilere görsel: `categories.image_path`, Yönetim › Kategoriler (ekle/düzenle/görsel yükle-kaldır/sırala; kursu olan kategori silinmez), ana sayfa kategori kartları görselli, 4 demo kategori için stok fotoğraf (kaynaklar `docs/09`). 243 test yeşil.

## Ana sayfa "Portal" girişi (hero yeniden tasarımı)
Basit slider yerine logodaki kapıdan çıkan portal sahnesi: koyu taş kemer + tepe taşı, içinde fotoğraf, üzerinde ters yönde dönen girdap kolları, merkezde nefes alan ışık, dışa yayılan ışık halkaları ve yükselen kıvılcımlar (`resources/css/portal.css`, `portalHero` Alpine bileşeni `resources/js/app.js`, `site/blocks/hero.blade.php`). Slayt geçişinde girdap hızlanır ("warp"), fare ile 3B eğilim/derinlik, "Kapıdan geç" bağlantısında sayfaya yaklaşma + ışık dolma animasyonu (Ctrl/Cmd-tık normal çalışır). Sekmeler "kapı seç" olarak slaytlar arası geçiş yapar. Erişilebilirlik: tek h1, `inert` pasif slaytlar, `prefers-reduced-motion`da tüm hareket kapalı (kapı sabit), ekran dışı/sekme gizliyken animasyon durur. Yalnız transform/opacity animasyonu; harici betik yok (CSP uyumlu). Slayt içeriği yine Yönetim › Ana sayfa'dan düzenlenir. Mobilde sahne küçülür, 375 px'te yatay taşma yok.

**Düzeltme:** Portal efekti slider'a istenmemişti; hero tekrar sade, profesyonel tam genişlik fotoğraf slider'ına çevrildi (portal.css kaldırıldı). Portal fikri ayrı öneri olarak kullanıcıya sunuldu, onay bekliyor.

**Açılış animasyonu:** Ana sayfada ilk ziyarette (tarayıcı oturumu başına bir kez) logodaki kapının açılıp içeri geçildiği ~2,5 sn'lik kısa giriş (`components/site/intro.blade.php`). "Girişi geç" düğmesi ve Esc ile atlanır; hareketi azalt tercihinde ve JS yokken hiç gösterilmez. Her ziyarette değil, yalnız ana sayfada.

## Eğitmenler
Eğitmen profili (`instructor_profiles`: unvan, biyografi, fotoğraf, uzmanlıklar, bağlantılar, yayın/öne çıkarma/sıra), herkese açık `/egitmenler` listesi ve `/egitmenler/{slug}` profil sayfası (biyografi, online ve yüz yüze eğitimleri, ortalama puan, JSON-LD Person), kurs sayfasında eğitmen kartı ve bağlantısı, ana sayfada "Eğitmenlerimiz" bloğu, site haritası. Eğitmen paneli: mevcut Yönetim paneli rolüne göre daralır (yalnız kendi kursları); yeni "Profilim" ekranından kendi profilini düzenler, yayınlayamaz. Yönetici: Yönetim › Eğitmenler (ekle: hesap + parola belirleme bağlantısı kuyruğa; düzenle, yayınla, öne çıkar, sırala; kursu olan eğitmenin yetkisi kaldırılamaz). 8 test.
Gelir paylaşımı aşağıdaki "Satış payları ve hakediş" bölümünde yapıldı.

## Giriş ve kayıt ekranları
İki bölmeli düzen (geniş ekranda fotoğraflı marka paneli + değer önerisi, sağda form), büyük alanlar, parola göster/gizle, kayıt formunda ad-e-posta yan yana. Mobilde tek sütun; 375 px'te taşma yok.

**Logo düzeltmesi:** önceki kırpma kemerin tepe taşını ve figürün ayaklarını kesiyordu; tüm logo varyantları (compact/full/icon, favicon, apple-touch) kaynaktan yeniden üretildi.

## Satış payları ve hakediş
Kurallar (kullanıcı kararı): her satış **sistem / yönetici / eğitmen** arasında bölünür (varsayılan 15 / 15 / 70, Yönetim › Ayarlar › Satış payları; kurs, etkinlik ve danışmanlık paketi başına ezilebilir, üçü birlikte girilir ve toplam 100 olmalı). Taban: müşterinin ödediği tutar (kupon indirimi düşülmüş, KDV dahil); kuponlu siparişte indirim kalemlere orantılı dağıtılır. Yönetici payı tek hesaba gider (Ayarlar'da seçilir). Eğitmeni olmayan üründe pay oluşmaz. Pay, iade süresi (varsayılan 14 gün, Ayarlar) dolunca ödenebilir olur; ödeme havale/EFT ile elle yapılır, yönetici Yönetim › Hakedişler'de "Ödendi" işaretler (site para göndermez). İade olunca paylar otomatik geri alınır: ödenmemiş pay iptal, ödenmiş pay için eksi düzeltme satırı açılır ve bir sonraki hakedişten düşer. **Abonelik:** satış tutarının eğitmen payı havuza girer; günlük görev (`abonelik-havuzu`, 04:10) iade süresi dolmuş havuzu, son 30 günde abonelik kapsamındaki kurslarda tamamlanan ders sayısına göre eğitmenlere böler; tamamlanan ders yoksa havuz bekler.
Ekranlar: Yönetim › Hakedişler (alacaklılar, ödeme, son hareketler), eğitmen için Kazançlarım (ödenebilir/bekleyen/ödenen, IBAN ve hesap sahibi; IBAN şifreli saklanır, TR+24 hane doğrulanır). Tablolar: `earnings`, `payouts`; `users.payout_iban/payout_holder`; `courses` ve `consulting_packages` pay sütunları; `consulting_packages.instructor_id`.
Varsayımlar: asgari ödeme tutarı yok; yönetici kendi IBAN'ını Yönetim › Hakedişler'deki "Benim ödeme bilgilerim" kartından girer; eğitmenin tek ürün payı sipariş kalemi başınadır; canlıya çıkmadan önce hukuki/vergisel yönü (eğitmen stopajı/fatura) muhasebeciyle netleştirilmeli.

## Mor logo ve marka rengi (22.12.2026)
- Yeni logo kaynağı: `design/logo/morfikportal-mor-logo.jpeg`; şeffaf PNG, ikon ve favicon buradan üretildi.
- Marka rengi yeşilden mora geçti (`brand #7027b5`, docs/07). Turuncu vurgu aynı kaldı.
- Üst menü, panel ve giriş ekranında sloganlı tam logo; kısa logo `size="sm"` ile kullanılabilir.

## Danışmanlık paketleri (22.12.2026)
- 7 gerçek paket `database/seeders/data/consulting_packages.json` (DemoCatalogSeeder). **Fiyatlar geçici demo fiyat**, panelden değiştirilecek.
- Paket alanları: görüşme şekli (online / yüz yüze / ikisi), yüz yüze şehirler, görüşme planı, görsel. Görseller Freepik/Magnific stoktan (`public/uploads/seed/danismanlik-*.jpg`).
- Randevuda öğrenci online/yüz yüze ve şehir seçer; yüz yüzede toplantı bağlantısı oluşmaz, adres ayrıca bildirilir (varsayım).
- Varsayım: süre bilgisi verilmedi, tüm seanslar 60 dk; geçerlilik 90–180 gün.

## Mağaza: ürün satışı (22.12.2026)
Kullanıcı kararları (tek tek soruldu):
- **Dijital ürün:** e-kitap (PDF/EPUB), ses vb. Kitaplar yalnız **e-kitap** olarak satılır. `/kitaplar` → `/magaza?tur=kitap`.
- **İndirme:** sınırsız, Panelim › Dosyalarım'dan; bağlantı kişiye özel, 15 dk imzalı + oturum/sahiplik kontrolü. Dosyalar `storage/app/private/products` (herkese açık değil).
- **Filigran:** PDF'lerin her sayfasına "Ad · e-posta · tarih" (FPDI + FPDF, saf PHP). İşlenemeyen PDF (yeni sıkıştırma/korumalı) filigransız iner ve loglanır. Türkçe harfler ASCII'ye çevrilir (FPDF çekirdek font).
- **Fiziksel ürün:** kargoyla, tek stok adedi (seçenek/varyant yok), sepette adet 1–10 (stok sınırı). Stok sipariş oluşurken ayrılır; iptal/süre dolumunda bir kez geri verilir. Ödenip iade edilen siparişte stok geri dönmez.
- **Kargo:** KKTC ve Türkiye ayrı sabit ücret + ayrı ücretsiz kargo eşiği (Yönetim › Ayarlar › Kargo). Eşik kupon sonrası ürün tutarına bakar; kupon kargoya uygulanmaz. Varsayılan demo: KKTC ₺90 / ₺1.500 üzeri ücretsiz, TR ₺150 / ₺2.500 üzeri ücretsiz (**gerçek ücretler girilecek**).
- **Kargo takip:** yönetici sipariş ekranında firma + takip no girer → müşteriye bir kez bildirim (`order_shipped`, WhatsApp şablonu Ayarlar'da).
- **Eğitmen payı:** ürüne eğitmen seçilirse üçlü pay; kargo ücreti paya girmez.
- **İade:** kullanıcı kararı "iade yok" — müşteri tarafında iade talebi yok; gerekirse yönetici mevcut "İade et" işlemini kullanır. Dijital üründe ödemede "indirme ile cayma hakkı sona erer" onayı alınır (`consents.type = digital_content`).
- **⚠ Hukuki not:** Fiziksel ürünlerde tüketicinin 14 günlük cayma hakkı mevzuatla tanınır ve sözleşmeyle kaldırılamayabilir (TR: Mesafeli Sözleşmeler Yönetmeliği; KKTC mevzuatı da kontrol edilmeli). İade ve İptal Koşulları ile Mesafeli Satış Sözleşmesi metni **hukukçu tarafından** ürün satışına göre güncellenmeli.
- Modül anahtarı `shop` (Ayarlar › Modüller). Kapalıyken mağaza/dosyalarım/ürün yönetimi 404, menüden kalkar, kitaplar tanıtım listesi olarak kalır.
- Migration mevcut `books` kayıtlarını e-kitap ürünü olarak `products`'a taşır (fiyat/dosya girilene kadar "Yakında"). `books` tablosu geri alma için duruyor, kullanılmıyor.
- `league/commonmark` güvenlik açığı için 2.11.1'e güncellendi (composer audit temiz).

## Şifa ve Enerji Çalışmaları (22.12.2026)
- Danışmanlık paketlerine `category` alanı: `danismanlik` | `sifa`. Şifa paketleri `/sifa-ve-enerji` sayfasında, menüde "Şifa ve Enerji". Satın alma/randevu danışmanlıkla aynı (modül anahtarı `appointments`).
- 4 paket: Mekan Temizliği (Kıbrıs, 60 dk), Prana Enerji Seansı (Kıbrıs, 60 dk), Theta Healing Seansı (Aydın, 45 dk, tek konu), Çakra Analizi (Kıbrıs/Aydın/Ankara, 60 dk). **Fiyatlar geçici demo** (₺2.000 / ₺1.750 / ₺1.500 / ₺1.750).
- Listedeki "Tetha" yazımı "Theta Healing" olarak düzeltildi (varsayım).

## Canlı online eğitimler (22.12.2026)
- Kullanıcı kararı: "Online Eğitimler" listesindeki "tek sefer" = **canlı online, tek oturum** (Zoom vb.).
- Etkinliklere `courses.is_live_online` bayrağı + oturuma `meeting_url`. Satış, bilet, kontenjan ve bekleme listesi yüz yüze etkinlikle aynı. Etkinlikler sayfasında "Canlı online eğitimler / Yüz yüze" filtresi.
- Bilet sahibi bağlantıyı Panelim › Biletlerim'de başlamadan `appointments.link_visible_minutes` (15) dk önce görür; online bilette QR yok. Hatırlatma e-postası ve takvim dosyası online metinle.
- 4 eğitim `database/seeders/data/live_trainings.json`: Evrensel Kuantum Yasaları, Duygu Düğümleri Çözme, Beden İnanç Tekniği, Bilinçaltı Sembol Dili. **Fiyatlar (₺1.500–1.750), tarihler (akşam 19:00–22:00), kontenjan (40) geçici demo**; toplantı bağlantısı oturum düzenlemeden girilir. Zoom otomatik toplantı oluşturma bu akışta yok (bağlantı elle).

## Fitness Danışmanlık (22.12.2026)
- Danışmanlık paketlerine isteğe bağlı `subgroup` (alt başlık) alanı. Alt başlıklı paketler kategori sayfasının sonunda kendi başlığı altında listelenir; sayfa başında başlığa atlama bağlantısı. Yönetimde paket formunda "Alt başlık".
- `/danismanlik` altında "Fitness Danışmanlık": Fitness Seans (online veya yüz yüze, birebir, 60 dk), Holistik Egzersiz Programı, Yoga Seansı (online, birebir, 60 dk). **Fiyatlar geçici demo** (₺1.000 / ₺2.500 / ₺900).
- Varsayımlar: Fitness Seans yüz yüze şehri **Kıbrıs**. Holistik Egzersiz Programı için biçim verilmediğinden **online, tek ön görüşme (60 dk) + kişiye özel program** olarak tanımlandı. Panelden değiştirilebilir.

## Mağaza fiziksel ürün: pandül (22.12.2026)
- Kullanıcı kararı: fiziksel ürün **pandül**. Demo "Ametist Kristal" yerine **Ametist Pandül** (`ametist-pandul`), görsel `seed/pandul.jpg`. Fiyat ₺650 (üstü çizili ₺750), stok 12: **geçici demo**.
- Varsayım: ölçüler (uç ~3 cm, zincir ~20 cm) ve açıklama metni örnektir; gerçek ürün bilgisi Yönetim › Ürünler'den girilir. Yerel veritabanındaki eski kayıt silinmeden yeniden adlandırıldı.
- Farklı taşlardan 3 pandül daha: **Akik** (₺550), **Obsidyen** (₺600), **Dumanlı Kuvars** (₺550); fiyat, stok ve ölçüler **geçici demo**. Taş adları stok fotoğraftaki görünüme göre verildi; gerçek ürün fotoğrafı ve taş bilgisi panelden girilmeli.

## Ana sayfa: Bütünsel şifa çalışmaları (22.12.2026)
- "Neden Morfik Portal?" bölümüne 5. kart: **Bütünsel şifa çalışmaları** — Kuantum düşünce teknikleri, enerji çalışmaları, meditasyon, farkındalık, holistik beslenme, yoga ve fitness. Yeni `leaf` simgesi.
- Bölüm ızgarası kart sayısına uyar (4 → 4 sütun, 5 → geniş ekranda 5 sütun, 1024'te 3+2).
- `home_blocks.json` yalnız boş veritabanında yüklenir; yerel veritabanına kart elle eklendi.

## Üst menü logosu (23.12.2026)
- Menü öğeleri arttıkça masaüstünde logo 16 px'e eziliyordu. Logo artık daralmaz (`shrink-0`, xl'de h-14); menü aralıkları ve yazı boyu biraz küçültüldü. 1280 ve 1440 px'te sığıyor.

## Üyelik planları (23.12.2026)
- Kullanıcı kararı: **Aylık plan ₺3.000**, **Yıllık plan ₺24.000**. Maddeler: aylık "Ayda bir Zoom toplantısı (soru-cevap)", yıllık "Her ay bir Zoom toplantısı (soru-cevap)"; ikisinde "Pandül çalışması" ve "Ürünlerde ve online eğitimlerde %10 indirim".
- Varsayım: mesajda ikinci plan da "Aylık" yazıyordu; ekran görüntüsü ve fiyat (12 × 2.000) nedeniyle **yıllık** kabul edildi.
- Planlara `features` (madde listesi) ve `member_discount` (%) alanları. Yönetim › Abonelikler formundan girilir. Planlar artık `data/plans.json` ile ProductionSeeder'dan gelir (canlıya da gider, var olan kayıt ezilmez).
- Üye indirimi: aktif aboneliği olan kullanıcının sepetinde **mağaza ürünleri ve online eğitimler** plan yüzdesi kadar indirimli fiyatlanır; yüz yüze etkinlik, danışmanlık ve abonelik indirimsiz. Kupon üye indiriminden sonraki tutara uygulanır. Sepette "Üye indirimi %10" ve liste fiyatı gösterilir.
- Planlar artık eğitim erişimi vermiyor (tüm kursları kapsar = kapalı). Zoom toplantısı ve pandül çalışması yalnız madde olarak listelenir; otomatik toplantı/randevu oluşturulmaz.

## Eğitmen: Ömer Oklu (23.12.2026)
- Gerçek eğitmen profili `data/instructors.json` ile ProductionSeeder'dan (canlıya da gider): unvan "Kuantum Düşünce Teknikleri Uygulayıcısı", uzmanlık "İçsel Farkındalık, Bilinçaltı, Kişisel Dönüşüm", kullanıcının verdiği biyografi. Listede ilk sırada, öne çıkan.
- **Yer tutucu e-posta** `omer.oklu@egitmen.invalid` (gerçek e-posta verilmedi). Yayından önce Yönetim › Eğitmenler'den gerçek adres girilmeli; ardından "Şifremi unuttum" ile parola belirlenir. Fotoğraf yok (baş harfler gösterilir), panelden yüklenir.
- Biyografide sade Markdown: `## ` ara başlık (sayfada h3), `**kalın**`, numaralı/madde liste, `> ` alıntı. Ham HTML kaçışlanır, `javascript:` bağlantıları atılır. Biyografi sınırı 10.000 karakter. Kurs sayfasındaki eğitmen özeti işaretlerden arındırılır.
- Canlı online eğitimler (Evrensel Kuantum Yasaları, Duygu Düğümleri Çözme, Beden İnanç Tekniği) demo veride Ömer Oklu'ya atandı (`live_trainings.json` "instructor"). Profil sayfasında "Canlı online eğitimleri" ayrı başlık (önceden "Yüz yüze etkinlikleri" altında görünüyordu).
- Danışmanlık paketlerine eğitmen atanmadı: paket eğitmeni yalnız hakediş payını belirliyor, randevu herhangi bir müsait eğitmenle alınabiliyor. Pay kararı kullanıcıda.
- Metin olduğu gibi alındı; yalnız "…Kuantum alan eğitimleri" cümlesine nokta eklendi. "Reiki insiyeleri" ifadesi kaynakta böyle (muhtemelen "inisiyasyonları").
- Ayrıca düzeltildi: JSON-LD'deki `'@context'` Blade'in `@context` direktifi sanılıp PHP koduna dönüşüyordu (ana sayfa, SSS, kurs, etkinlik, eğitmen). Artık geçerli; testli.

## Canlıya taşıma: Git ile yayın (23.12.2026)
- cPanel hesabı `morf6075`, ana dizin **`/home2/morf6075`** (rehberdeki `/home/...` değil). Giriş `https://srvc197.trwww.com:2083` (`morfikportal.com:2083` sertifika hatası verir). PHP **8.4** (Laravel 13 uyumlu; gereken eklentiler açık), SSL AutoSSL ile geçerli (23.03.2027'ye kadar).
- Veritabanı `morf6075_morfik`, kullanıcı `morf6075_morfik` (ALL PRIVILEGES). Parolayı kullanıcı üretti ve sakladı.
- GitHub deposu `ahmeterhancy-cpu/morfikportal` **herkese açık** (kullanıcı kararı: cPanel kimlikli klon adresini reddediyor, SSH anahtar ekranı yok). Gizli bilgi taraması temiz; `.env` ve `deploy/` git'te yok.
  - `master`: kaynak kod.
  - `yayin`: `/paket b` çıktısının (vendor + build dahil) kendisi + `.cpanel.yml`. Dağıtım `morfik/` → `~/morfik`, `public_html/` → `~/public_html` kopyalar ve `bootstrap/cache/config.php` ile `routes-v7.php`'yi siler. `.env` ve `public_html/uploads` korunur; silinen dosyalar sunucuda kalır (zip yöntemi gibi).
- Sunucu klonu `~/repositories/morfikportal`, dal `yayin`. İlk dağıtım (paket 20261223-1556, master 72d893f) başarılı: `/.env` 403, `/build/manifest.json` 200, ana sayfa 500 (`.env` henüz yok, beklenen).
- **Güncelleme akışı:** `/paket b` → zip'i boş bir klasöre aç, `yayin` dalının üzerine koy (`.cpanel.yml` kalsın), `git add -A -f` + commit + push → cPanel › Git Version Control › Manage › Pull or Deploy: "Update from Remote", ardından "Deploy HEAD Commit". Migration varsa `/_ops/migrate` (docs/13 "Güncelleme yayını").
- `.env` sunucuda (izin 0640): gizli olmayan değerleri Claude yazdı, `APP_KEY`, `DB_PASSWORD`, `OPS_*` gizlilerini kullanıcı girdi. `OPS_ALLOWED_IPS=185.43.229.57`.
- **MyISAM sorunu:** sunucunun varsayılan motoru MyISAM; ilk migrate `users_email_unique` indeksinde "max key length 1000 bytes" ile durdu. `config/database.php` mysql/mariadb `engine` artık `env('DB_ENGINE','InnoDB')`. Yarım kalan tablolar için boş veritabanı silinip aynı adla yeniden açıldı (yetkiler yeniden verildi).
- Zamanlayıcı `heartbeat` artık bakım modunda da çalışır (`evenInMaintenanceMode`); diğer işler bakımda durur. Böylece kurulumda `cron_ok` doğrulanabiliyor.
- Kurulum (23.12.2026, paket 20261223-1637 / master c97a438): `down`, `migrate`, `seed-required`, `make-admin`, `optimize` hepsi ok. `health`: database ok, cron_ok true, config_cached true, storage/uploads yazılabilir, bakım modu açık (site 503, `/.env` 403).
- Cron (cPanel, her dakika): `/usr/local/bin/php /home2/morf6075/morfik/artisan schedule:run` ve `... queue:work --stop-when-empty --max-time=50` (CloudLinux PHP seçicisi 8.4).
- **Her dağıtımdan sonra** `.cpanel.yml` `config.php`'yi sildiği için ops açıkken `/_ops/optimize` çağrılmalı (ops kapalıyken gerek yok; uygulama `.env`'yi doğrudan okur).
- **24.12.2026 düzeltmeleri:** `APP_KEY` sunucu `.env`'de boştu ve önbellekler bu hâlde kurulmuştu. Sonuçlar: bakım bypass'ı çalışmadı (`storage/framework/down` içinde `secret` null; `bakim` değeri elle yazıldı), bypass sonrası 500 `MissingAppKeyException`, sonra Livewire JS 404 (Livewire uç nokta öneki `livewire-{sha256(APP_KEY)}`, eski rota önbelleği boş anahtarlı öneki tutuyordu). Kullanıcı `APP_KEY`'i girdi; `config.php` ve `routes-v7.php` silindi; site bypass ile açıldı, yönetici girişi yapıldı. Ders: `.env` değişince (özellikle `APP_KEY`) önbellekler yeniden kurulmalı; `down` zaten açıkken tekrar çağrılınca gizli değeri güncellemez. `APP_KEY` bir daha değiştirilmez. Önbellekler şu an kapalı; sonraki `/_ops/optimize`'da kurulacak.
- **Yönetim paneli görünümü (24.12.2026):** iskelet yenilendi (ikonlu kenar menü, kullanıcı kutusu, başlık+alt başlık+eylem yuvası, içerik `max-w-6xl`); `.admin-ui` altında yoğun alanlar (42 px), tablo başlıkları, dosya seçici ve kart başlıkları `app.css`'te katmansız kurallarla. Yeni bileşenler: `x-admin.section` (solda açıklama, sağda alanlar), `x-admin.stat`, `x-ui.switch`. Ayarlar (bölüm gezinmesi, anahtarlar, yapışkan kaydet çubuğu), Gösterge Paneli ve Site Metinleri yeniden düzenlendi; diğer sayfalar ortak kurallardan yararlanıyor. 1440 ve 375 px'de kontrol edildi, yatay taşma yok.
- **Kullanıcılar sayfası (24.12.2026, kullanıcı isteği):** `/yonetim/kullanicilar` (yalnız yönetici): tüm hesaplar, rol sekmeleri ve arama; her hesapta düzenleme ekranı: ad/e-posta/telefon, e-posta doğrulandı anahtarı, rol (dördü de; eğitmen yapılana yayında olmayan profil açılır), sıfırlama bağlantısı gönderme (kuyrukta), yöneticinin yeni parola belirlemesi (oturumlar kapanır), yumuşak silme. Korumalar: kendi yönetici yetkisi/hesabı, son yönetici, kursu olan eğitmen. Testli.
- **Canlıda demo içerik (kullanıcı isteği 24.12.2026):** `/_ops/seed-demo` → `LiveDemoSeeder`: DemoSeeder'ı çalıştırır ama yasal metinleri yayımlamaz, `yonetici@demo.test`/`asistan@demo.test` açmaz, tüm `*@demo.test` hesaplarına rastgele parola verir. **Yayına çıkmadan önce demo veri (demo kurslar, siparişler, `*@demo.test` kullanıcılar) silinmeli.** Ops eylemlerine `set_time_limit(300)` eklendi.
- **Dağıtım 24.12.2026 (paket 20261224-0033 / master 2c96029):** panel yenileme + Kullanıcılar + seed-demo canlıda. İlk `seed-demo` "Cannot resolve public path" ile düştü: DomPDF varsayılanı `base_path('public')` Yöntem B'de yok → `config/dompdf.php` `public_path()` (sertifika PDF'leri de etkilenirdi). Düzeltmeden sonra `seed-demo` ve `optimize` ok; `/egitimler`, `/egitmenler`, `/magaza` demo içerikle 200, çerezsiz ziyaretçi 503.
- **LMS: rsanal eşitliği ve ötesi (24.12.2026, kullanıcı isteği):** rsanal (`F:\Yazılımlar\rsanal`) kurs yönetimiyle madde madde karşılaştırıldı; eksikler tamamlandı. Rotalar `routes/lms/*.php`.
  - Kurs listesi: durum sekmeleri+sayılar, Çöp (geri yükle; satış/kayıt/bilet varsa kalıcı silme reddedilir), sıralama, toplu işlem, kapak, öğrenci sayısı, eski fiyat, Görüntüle, **Kopyala** (yeni; ders ek dosyaları kopyalanmaz).
  - Kurs formu: tanıtım videosu, kazanımlar, gereksinimler, SSS, erişim süresi (`access_months`; satın almada `enrollments.ends_at`, yeniden alımda uzatma), ön koşul kurs, ileri tarihli yayın. **`scopePublished` artık `published_at` gelecekteyse kursu gizler (site geneli, öğrencinin listesi dahil).**
  - Müfredat: sürükle-bırak (bölümler arası taşıma), m:ss süre, drip (`drip_days`, `available_at`), canlı/ödev ders türleri, satır içi hızlı düzenleme. Kilit tarihi = kayıt başlangıcı (gün başı) + drip_days; abonelikte abonelik başlangıcı.
  - Ders ekranı: anahat (kilit/tarih), önceki/sonraki (kilitliyi atlar), tamamla/geri al, %90'da otomatik tamamlama (YouTube/Vimeo/Bunny postMessage; gerçek tarayıcıda denenmedi), kaldığın yerden devam (`lesson_progress.last_viewed_at`), zaman damgalı notlar, ders soru-cevap akışı, öğrenci ek indirme (erişim denetimli), N/P/M kısayolları, kalan süre. Tamamlamayı geri almak verilmiş sertifikayı geri almaz.
  - Sınavlar: global liste (`/yonetim/sinavlar`), tek/çok seçmeli, doğru-yanlış, açık uçlu (elle puanlama), puan, açıklama, süre (sunucu denetimli), deneme sınırı, karıştırma, cevap gösterme politikası, soru düzenleme/sıralama, başka sınavdan soru kopyalama, soru bazında doğru oranı, denemeler ve yeniden puanlama. Asistan görüntüler ve puanlar, düzenleyemez (varsayım). Eski `POST panel/sinavlar/{quiz}` rotası hâlâ çalışıyor (QuizGrader'a bağlı), ileride kaldırılabilir.
  - Kapsam dışı bırakılanlar (2. sıra): çok günlü oturum + QR yoklama, etkinlik takvimi, sertifika şablonu seçimi, CSV içe aktarma.
  - 335 test yeşil.
  - **Canlıya dağıtıldı (24.12.2026 08:17):** paket `20261224-0812` (master da801d7, yayin dfb0f0b), cPanel deploy #6 başarılı. `/_ops/migrate` 4 migration çalıştırdı (100011, 200001, 300001, 300002), `optimize` ok, health: db ok, cron ok, bakım modu açık. Bakım çerezli `/`, `/egitimler`, kurs detayları, `/etkinlikler` 200; `/yonetim/kurslar`, `/yonetim/sinavlar`, `/yonetim/kullanicilar`, `/panel/egitimlerim` girişe 302. Yönetim ekranları canlıda oturumla gezilmedi.
- Kalan: Yönetim paneli içerik/ayarlar, yasal metinler, SMTP, Tiko; yayına çıkışta `OPS_*` satırlarını boşaltıp `bootstrap/cache/config.php` silinecek (docs/13 Adım 11). `public_html/index.php5` ve `index.php8` (Turhost varsayılanı, 403) silinebilir.
