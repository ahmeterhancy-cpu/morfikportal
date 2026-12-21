# 09 — İçerik ve veri

Site sıfırdan başlıyor; taşınacak veri yok. Gerçek içerik henüz yok, bu yüzden seed yer tutucu içerik + demo senaryosuyla başlar, gerçek içerik panelden girilir.

## Kullanıcıdan gelecek
| İçerik | Durum | Not |
|---|---|---|
| Tam yasal unvan, adres, vergi no, telefon, e-posta, sosyal medya | bekleniyor | `settings`'e girilir |
| Logo, favicon | bekleniyor | Faz 1'de geçici wordmark |
| Kurs/etkinlik/danışmanlık/abonelik listesi ve fiyatlar | bekleniyor | Yer tutucu seed |
| Eğitmen bilgileri ve fotoğrafları | bekleniyor | |
| Yasal metinler (7 adet) | kullanıcı hazırlıyor | Panelden `pages` |
| Banka hesap bilgisi (havale) | bekleniyor | `settings` |
| Tiko, Zoom, WhatsApp, Bunny/Vimeo anahtarları | bekleniyor | Yalnız `.env`, sohbete yazma |
| Kitap listesi (tanıtım) | bekleniyor | |

## Seed yapısı
`data/seed/*.json` (kategoriler, kurslar, oturumlar, paketler, planlar, SSS, kitaplar, yasal sayfa iskeletleri, ana sayfa blokları). Faz 2'de `database/seeders/data`'ya kopyalanır (pakete girsin). `ProductionSeeder` idempotent; yer tutucu metinler `[Köşeli]` yazılır ve yayından önce değiştirilir.

## Eşleme tablosu (Faz 2'de doldurulur)
| seed dosyası | tablo | not |
|---|---|---|
| `categories.json` | categories | |
| `courses.json` | courses, sections, lessons | |
| `sessions.json` | course_sessions | tarihler `travelTo` testine uygun sabit |
| `consulting.json` | consulting_packages | |
| `plans.json` | subscription_plans | |
| `faq.json`, `books.json`, `pages.json`, `home_blocks.json` | ilgili tablolar | |

## Demo senaryosu (DemoSeeder)
Demo öğrenci (satın almış kurs, ilerleme, bileti, randevusu, sertifikası), demo eğitmen, demo yönetici, birkaç sipariş (paid/pending havale/failed), aktif abonelik. Demo kimlik bilgileri yalnız yerel; canlıda DemoSeeder çalışmaz.
