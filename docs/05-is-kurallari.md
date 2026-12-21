# 05 — İş kuralları

Aşağıdakiler varsayılan kurallardır; değişenler `docs/11`'de kararlaşınca güncellenir.

## Erişim
- **Online kurs:** ödeme onaylanınca `enrollment` (bitiş yok, ömür boyu). Havale: admin onayı sonrası.
- **Abonelik:** aktif aboneliğin kapsamındaki içeriğe erişim; bitişte erişim kapanır, ilerleme saklanır. Satın alınmış kurs abonelikten bağımsız kalır. Abonelik yüz yüze etkinlikte ayrıcalık VERMEZ (varsayılan).
- **Doğrulanmamış e-posta** ile satın alma engellenir.
- **Danışmanlık:** paket satın alınca `consulting_credits` (N hak, geçerlilik süresi). Randevu bir hak düşer; iptal/erteleme en az 24 saat önce yapılırsa hak iade edilir, geç iptalde düşer.

## Kontenjan ve bekleme listesi (modül: kontenjan)
- Oturum kontenjanı `lockForUpdate` ile transaction içinde düşülür.
- Dolunca bekleme listesi; yer açılınca sıradakine 24 saat süreli e-posta/WhatsApp bildirimi.
- Bilet: QR (SVG) kod; yoklama QR okutarak veya listeden.

## Randevu (modül: randevu)
- Eğitmen müsaitlik kuralları + istisnalar; çakışma `unique(instructor_id, starts_at)` + transaction.
- Toplantı: `MeetingProvider` — Zoom API ile otomatik oluşturma; hata/anahtar yoksa manuel link alanı.
- Hatırlatma: 24 saat ve 1 saat önce (e-posta + WhatsApp).

## Kupon
Yüzde veya tutar; ürün/kategori kapsamı, toplam ve kişi başı kullanım limiti, başlangıç/bitiş. Hesap kuruşla; indirim sonrası tutar 0'ın altına inmez. Kullanım ödeme onayında `coupon_redemptions`'a yazılır.

## Ödeme ve sipariş
Durumlar: `pending → paid | failed | cancelled | refunded`. Tiko callback'i idempotent (aynı referans iki kez işlenmez). Havale siparişi 3 gün içinde onaylanmazsa otomatik iptal (varsayılan). Erişim yalnız `paid`'de açılır.

## Sertifika (modül: sertifika)
Online kurs: tüm derslerin tamamlanması + varsa quiz geçme notu. Etkinlik: tüm günlere katılım (yoklama). Numara `MP-2026-000001` biçimi; PDF dompdf; `/sertifika-dogrula` ile kod doğrulama.

## Yorum ve Soru-Cevap
Satın almış öğrenci yorum yazar; moderasyonda onaylanınca yayınlanır. Soru-cevapta eğitmen/asistan yanıtlar.

## Bildirimler (hepsi kuyruğa)
| Olay | E-posta | WhatsApp |
|---|---|---|
| Kayıt / e-posta kodu | ✔ | |
| Sipariş alındı / ödendi / havale bekliyor | ✔ | |
| Randevu onay + hatırlatma | ✔ | ✔ |
| Etkinlik bileti + hatırlatma | ✔ | ✔ |
| Bekleme listesinden yer açıldı | ✔ | ✔ |
| Abonelik bitiyor / bitti | ✔ | |
| Sertifika hazır | ✔ | |
WhatsApp yalnız onay (ETK/açık rıza) vermiş kullanıcıya ve şablon onaylıysa gider. Yerelde `log` sürücüsü.

## Yetki matrisi (özet)
| İş | ogrenci | asistan | egitmen | yonetici |
|---|---|---|---|---|
| Kendi paneli | ✔ | ✔ | ✔ | ✔ |
| Yoklama, yorum/soru moderasyonu | | ✔ | ✔ | ✔ |
| Kendi kurs/etkinlik/randevu yönetimi | | | ✔ | ✔ |
| Sipariş, kupon, ayarlar, kullanıcılar, metinler | | | | ✔ |

## Yasal
Yasal metinler (KVKK, açık rıza, gizlilik, çerez, mesafeli satış, ön bilgilendirme, iade) kullanıcı tarafından hazırlanır. Taslak/boş sürümde kayıt ve ödeme "henüz yayımlanmadı" uyarısıyla kapalı kalır. Yüz yüze etkinlik iadesi dijital içerik kuralından ayrı, elle işlenir.
