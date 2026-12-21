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
