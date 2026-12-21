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
