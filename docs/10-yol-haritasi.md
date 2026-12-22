# 10 — Yol haritası

> **Durum (2026-12-22):** Faz 0–14 tamamlandı ve test edildi (ayrıntı `docs/ilerleme.md`). Kalan işler kod değil, kullanıcıdan gelecek girdilerdir: `docs/11-acik-konular.md` ve `docs/13` Adım 9–10.

Her faz `/faz <numara>` ile başlar. Faz sonunda: test yeşil, build hatasız, `ilerleme.md` güncel, commit. Faz 8, 9, 10 modül anahtarlarının arkasındadır ama ilk sürümde açıktır.

| Faz | Kapsam | Kabul |
|---|---|---|
| 0 | Laravel 13 kurulumu, Tailwind/Vite/Alpine/Livewire/Fortify/spatie/Pest, `.env.example`, `.env.production.example`, `config/morfik.php`, ops uç noktası (rsanal'dan), `scripts/build-package.*`, `scripts/kontrol.php`, `server.php`, modül anahtarları, Site Metinleri altyapısı | test+build yeşil, paket zip üretiyor, ops testli |
| 1 | **Tasarımı sıfırdan üret** (yön önerisi → onay), token'lar, ui bileşenleri, 4 layout, hata sayfaları, `Navigation`, `design/` doldurulur, `docs/04`/`07` güncellenir | 3 layout 1440/390'da onaylı tasarımla örtüşüyor |
| 2 | Tüm migration, model, enum, factory; `ProductionSeeder` + `DemoSeeder` | `migrate:fresh --seed` temiz |
| 3 | Herkese açık sayfalar, çerez onayı, SEO meta, JSON-LD, sitemap/robots, iletişim formu | çerez reddinde analitik yok |
| 4 | Kayıt, 6 haneli e-posta kodu, onay kayıtları (KVKK/ETK), giriş, Hesabım | kuyruğa alınmış e-postalar |
| 5 | Sepet, kupon, sipariş, Tiko + sahte sürücü, havale, idempotent callback, teslim | callback/kupon testleri |
| 6 | Öğrenci paneli, ders izleme (`VideoProvider`: Bunny/Vimeo/YouTube), quiz, ilerleme, erişim | erişim testleri |
| 7 | Admin: kurs listesi, oluşturucu, müfredat, quiz | |
| 8 | Yüz yüze: oturum, kontenjan, QR bilet, yoklama, bekleme listesi | kontenjan `@group mysql` testi |
| 9 | Danışmanlık: paket, kredi, müsaitlik, randevu, Zoom (`MeetingProvider`) | çift kayıt testi |
| 10 | Abonelik, kupon yönetimi, sertifika PDF + doğrulama, yorum/Soru-Cevap moderasyonu | |
| 11 | Admin: gösterge paneli, siparişler, öğrenciler, ana sayfa blokları, sayfalar, raporlar, ayarlar | |
| 12 | Bildirimler (e-posta + WhatsApp Cloud API şablonları), zamanlanmış görevler, yedek, health | `Schedule::job/call` |
| 13 | Güvenlik başlıkları, performans, erişilebilirlik, SEO cilası (301/içe aktarma YOK) | |
| 14 | Uçtan uca kabul testleri, yayın paketi, `docs/13` adım adım yayın talimatı, yönetim kılavuzu | |

## Hazır prompt kalıbı
```
/faz N — CLAUDE.md ve docs/10'daki Faz N bölümünü, ilgili docs dosyalarını ve onaylı tasarımları oku. Kapsamı uygula, testleri yaz, test+build çalıştır, docs/ilerleme.md'yi güncelle, commit at (push yok). Açık soruları faz sonunda tek liste yap.
```

## Faz 1 özel prompt
```
/faz 1 — Tasarım hazır değil. Önce iki marka yönü öner (renk, yazı, ana sayfa taslağı) ve benim seçimimi bekle. Sonra docs/07'yi doldur, token'ları Tailwind'e kur, layout'ları ve ui bileşenlerini yaz, ekranları design/ altına kaydet. Jenerik koyu/gradyan/glow/hap düğme yok.
```
