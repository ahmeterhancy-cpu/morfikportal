# 07 — Tasarım sistemi

Tasarım sıfırdan üretildi (Faz 1). Logo geçici wordmark + SVG (`x-ui.logo`, `public/favicon.svg`); gerçek logo gelince değiştirilir.

## Süreç (Faz 1)
1. Marka duyarlılığı için kısa yön önerisi (2 seçenek) → kullanıcı seçer.
2. Token'lar (aşağıda) → ana sayfa, eğitim listesi, kurs detay, panel, admin için masaüstü + mobil ekranlar (`design/html`, `design/screens`).
3. Kullanıcı onayı → `docs/04` tasarım adı sütunu doldurulur.

## Kurallar
- Açık, sade, markaya özgün. Koyu zemin + gradyan + glow + hap düğme (jenerik AI görünümü) YOK.
- Tek responsive görünüm; breakpoint'ler: 390 (mobil), 768, 1024, 1440.
- 390'da yatay taşma yok; dokunma hedefleri ≥ 44 px; odak halkası görünür; kontrast WCAG AA.
- Renk/boşluk/yazı yalnız token'dan (`resources/css/app.css` içinde `@theme`); inline renk yok.

## Token'lar (Faz 1, yön: derin yeşil marka; kullanıcı geri bildirimiyle krem zemin ve serif başlık bırakıldı)
Kaynak: `resources/css/app.css` › `@theme`. Canlı örnek: yerelde `/_tasarim`.
| Grup | Değer |
|---|---|
| Zemin / yüzey | `paper #f4f5f7`, `surface #ffffff` |
| Metin | `ink #14181f`, `muted #596270` |
| Kenarlık | `line #e1e4e9`, `line-strong #c7ccd4` |
| Marka (derin yeşil) | `brand #1f4d43`, `brand-700 #173b33`, `brand-100 #d5e4df`, `brand-50 #eaf1ee` |
| Vurgu (turuncu, az kullan) | `accent #c0601f`, `accent-700 #9c4c15`, `accent-50 #fbefe5` |
| Durum | success `#2b7a4b`, warning `#a8700f`, danger `#b42318` (+ `-50` zeminler) |
| Yazı | Başlık ve gövde: sistem sans (650 ağırlık, dar harf aralığı). Dış font yok (KVKK ve hız). |
| Köşe | sm 4, md 8, lg 12 px; hap yok |
| Gölge | `shadow-card`, `shadow-pop` |
| Konteyner | `container-page` max 72rem |

Breakpoint notu: masaüstü üst menü `xl` (1280) ve üstünde; altında hamburger. Alt sekme çubuğu `lg` altında.

## Bileşenler (`resources/views/components/ui`)
button, chip, card, input, select, textarea, toggle, modal, accordion, tabs, table→mobilde kart listesi, badge, alert, pagination, breadcrumb, price, progress, empty-state.

## Layout'lar
`site` (header, mobil menü/alt sekme, footer, WhatsApp yüzen buton), `panel`, `admin` (masaüstü yan menü, mobil üst bar/alt menü), `auth`. Hata sayfaları: 404, 419, 429, 500, 503.
