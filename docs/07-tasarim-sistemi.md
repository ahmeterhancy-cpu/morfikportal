# 07 — Tasarım sistemi

Tasarım hazır değil; Faz 1'de sıfırdan üretilir. Bu dosya Faz 1'de doldurulacak iskelettir.

## Süreç (Faz 1)
1. Marka duyarlılığı için kısa yön önerisi (2 seçenek) → kullanıcı seçer.
2. Token'lar (aşağıda) → ana sayfa, eğitim listesi, kurs detay, panel, admin için masaüstü + mobil ekranlar (`design/html`, `design/screens`).
3. Kullanıcı onayı → `docs/04` tasarım adı sütunu doldurulur.

## Kurallar
- Açık, sade, markaya özgün. Koyu zemin + gradyan + glow + hap düğme (jenerik AI görünümü) YOK.
- Tek responsive görünüm; breakpoint'ler: 390 (mobil), 768, 1024, 1440.
- 390'da yatay taşma yok; dokunma hedefleri ≥ 44 px; odak halkası görünür; kontrast WCAG AA.
- Renk/boşluk/yazı yalnız token'dan (`resources/css/app.css` içinde `@theme`); inline renk yok.

## Token'lar (Faz 1'de doldurulur)
| Grup | Değer |
|---|---|
| Renk: marka, vurgu, yüzey, metin, kenarlık, durum (başarı/uyarı/hata) | `[...]` |
| Yazı: font ailesi (Türkçe karakter desteği şart), ölçek, ağırlık | `[...]` |
| Boşluk ölçeği, köşe yarıçapı, gölge | `[...]` |
| İkon seti | `[...]` |

## Bileşenler (`resources/views/components/ui`)
button, chip, card, input, select, textarea, toggle, modal, accordion, tabs, table→mobilde kart listesi, badge, alert, pagination, breadcrumb, price, progress, empty-state.

## Layout'lar
`site` (header, mobil menü/alt sekme, footer, WhatsApp yüzen buton), `panel`, `admin` (masaüstü yan menü, mobil üst bar/alt menü), `auth`. Hata sayfaları: 404, 419, 429, 500, 503.
