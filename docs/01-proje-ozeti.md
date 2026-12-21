# 01 — Proje özeti

## Amaç
Morfik Portal (morfikportal.com), tek satıcı (Morfik Portal) tarafından işletilen Türkçe bir eğitim platformudur. Ziyaretçi ürünleri inceler, üye olur, satın alır; öğrenci panelinden eğitimine erişir. Yönetim paneliyle içerik, sipariş, öğrenci ve randevular yönetilir.

## Kullanıcı tipleri
| Rol | Yetki özeti |
|---|---|
| Ziyaretçi | Herkese açık sayfaları gezer, iletişim formu gönderir, sepete ekler |
| Öğrenci (`ogrenci`) | Satın alır, panelinden kurs izler, bilet/randevu/sertifika alır |
| Eğitmen (`egitmen`) | Kendi kurs/etkinliğini yönetir, yoklama, öğrenci soruları |
| Asistan (`asistan`) | Yoklama, soru-cevap ve yorum moderasyonu, sınırlı yönetim |
| Yönetici (`yonetici`) | Her şey: ürünler, siparişler, ayarlar, metinler, kullanıcılar |

Yetki matrisi `docs/05`'tedir.

## Ürün türleri ve erişim kuralı
| Tür | Erişim kuralı |
|---|---|
| Online kurs | Tek seferlik satın alma, ömür boyu erişim |
| Yüz yüze etkinlik (atölye, eğitim, kamp) | Oturum seçimi + QR bilet, kontenjanlı, bekleme listesi, yoklama |
| Danışmanlık | Paket = N görüşme hakkı; randevu alınarak kullanılır; Zoom veya manuel link |
| Abonelik | Süreli (aylık/yıllık) plan; süre bitince abonelik kapsamındaki içeriğe erişim kapanır |
| Kitap | Sadece tanıtım (satılmaz, varsayım) |

## İlk sürümdeki modüller
Sertifika, randevu, kontenjan, üyelik sayfası: **hepsi açık**, modül anahtarıyla kapatılabilir.

## Entegrasyonlar
| Servis | İlk sürüm |
|---|---|
| Tiko (ödeme) | Evet |
| Havale/EFT | Evet (admin onayı) |
| Video: Bunny / Vimeo / YouTube | Evet (`VideoProvider`, ders başına sağlayıcı seçilebilir) |
| Zoom | Evet (`MeetingProvider`; API yoksa manuel link yedeği) |
| WhatsApp | Evet (`MessagingChannel`; wa.me bağlantıları + Cloud API şablon mesajları) |
| e-Arşiv fatura | Hayır (`NullInvoiceProvider`, fatura manuel) |

## Kapsam dışı
Eski siteden veri taşıma, 301 yönlendirmeler, çok dillilik, kitap satışı/kargo/stok, staging ortamı, mobil uygulama.
