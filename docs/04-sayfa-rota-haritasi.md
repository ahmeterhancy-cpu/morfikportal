# 04 — Sayfa ve rota haritası

Tasarım yok; Faz 1'de ekranlar üretilip `design/screens` (PNG) ve `design/html` altına kaydedilir. "Tasarım adı" sütunu o zaman doldurulur: masaüstü `X`, mobil `MX`. İkisi tek responsive görünüm.

## Herkese açık
| Rota | Sayfa | Modül anahtarı | Tasarım (X / MX) |
|---|---|---|---|
| `/` | Ana sayfa (`home_blocks`) | | |
| `/egitimler` | Eğitim listesi (filtre, arama, sıralama) | | |
| `/egitimler/{slug}` | Kurs detay | | |
| `/etkinlikler`, `/etkinlikler/{slug}` | Yüz yüze etkinlikler, takvim | kontenjan | |
| `/danismanlik` | Danışmanlık paketleri | randevu | |
| `/uyelik` | Abonelik planları | uyelik | |
| `/kitaplar` | Kitap tanıtımı | | |
| `/hakkimizda`, `/iletisim`, `/sss` | Kurumsal | | |
| `/yasal/{slug}` | KVKK, gizlilik, mesafeli satış, iade, çerez | | |
| `/sertifika-dogrula` | Sertifika doğrulama | sertifika | |
| `/sitemap.xml`, `/robots.txt` | SEO | | |

## Üyelik ve satın alma
`/giris`, `/kayit`, `/eposta-dogrula`, `/sifremi-unuttum`, `/sifre-sifirla` · `/sepet`, `/odeme`, `/odeme/sonuc`, `/odeme/havale/{siparis}`

## Öğrenci paneli (`/panel`)
`/panel` özet · `/panel/egitimlerim` · `/panel/egitimlerim/{kurs}/izle` · `/panel/biletlerim` · `/panel/randevularim` · `/panel/sertifikalarim` · `/panel/siparislerim` · `/panel/abonelik` · `/panel/hesabim`

## Yönetim (`/yonetim`, rol süzgeçli)
`/yonetim` gösterge paneli · `/yonetim/kurslar` (+oluşturucu, müfredat, quiz) · `/yonetim/etkinlikler` (+oturum, yoklama) · `/yonetim/danismanlik` (+müsaitlik, randevular) · `/yonetim/abonelikler` · `/yonetim/siparisler` · `/yonetim/ogrenciler` · `/yonetim/kuponlar` · `/yonetim/sertifikalar` · `/yonetim/yorumlar` · `/yonetim/sorular` · `/yonetim/ana-sayfa` · `/yonetim/sayfalar` · `/yonetim/site-metinleri` · `/yonetim/raporlar` · `/yonetim/ayarlar` (modül anahtarları, banka, bildirim şablonları)

## Sistem
`/_ops/*` (token + IP) · `/odeme/tiko/bildirim` (Tiko callback, CSRF dışı, imza doğrulamalı)
