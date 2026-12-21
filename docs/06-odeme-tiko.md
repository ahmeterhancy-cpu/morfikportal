# 06 — Ödeme: Tiko + havale/EFT

> **Uyarı:** Tiko API ayrıntılarını (uç noktalar, imza/hash, callback alanları, test kartları) bilmiyorum ve tahmin etmeyeceğim. Faz 5'ten önce kullanıcıdan Tiko geliştirici dokümanı veya örnek entegrasyon istenir (açık konu #2). Aşağıdaki akış genel iskelettir; `[DOĞRULANACAK]` işaretli yerler dokümana göre doldurulur.

## Mimari
`PaymentGateway` interface: `start(Order): PaymentStart`, `handleCallback(Request): PaymentResult`, `refund(Payment)`.
Sürücüler: `TikoGateway`, `BankTransferGateway`, `FakeGateway` (yerel/test, `PAYMENT_DRIVER=fake`).

## Kart akışı (Tiko)
1. Sepet → sipariş (`pending`), tutar kuruş, KDV dahil.
2. `TikoGateway::start`: [DOĞRULANACAK: ödeme oturumu/iFrame/yönlendirme isteği, gönderilen alanlar, imza].
3. Kullanıcı ödemeyi tamamlar → `/odeme/sonuc` (sadece bilgi; erişim açmaz).
4. Tiko callback `/odeme/tiko/bildirim`: [DOĞRULANACAK: imza doğrulama]. İmza hatalıysa reddet. Başarılıysa transaction içinde: `payments` kaydı, sipariş `paid`, `Enrollment`/bilet/kredi oluştur, kupon kullanımı yaz, bildirimleri kuyruğa at.
5. Idempotency: `unique(provider, provider_reference)`; aynı bildirim ikinci kez gelirse sadece başarılı yanıt dön.
6. Callback yanıt biçimi: [DOĞRULANACAK].

## Havale/EFT
Sipariş `pending`, banka bilgisi (ayarlardan) ve sipariş numarası açıklama olarak gösterilir. Kullanıcı dekont yükleyebilir. Admin `/yonetim/siparisler`'den onaylar → akış 4. adımdaki teslim ile aynı. 3 gün onaysızsa otomatik iptal (zamanlanmış görev).

## Test
- Yerelde sadece `FakeGateway` (başarılı/başarısız/zaman aşımı senaryoları).
- Tiko test modu: [DOĞRULANACAK: test kartları/ortam].
- Pest: callback imzası, idempotency, çift bildirim, tutar uyuşmazlığı, kupon, havale onayı.

## Canlıya çıkış
`TIKO_TEST_MODE=0` ve `PAYMENT_DRIVER=tiko` kullanıcının açık onayıyla ve yasal metinler yayımlandıktan sonra açılır. Staging olmadığı için ilk canlı ödeme kullanıcı tarafından küçük tutarlı bir test ürünüyle denenir.
