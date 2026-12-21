# 03 — Veritabanı

Kolon ayrıntıları Faz 2'de migration yazılırken kesinleşir; burada tablo listesi ve ilişkiler var. Para: kuruş (integer). Zaman: UTC saklanır. Tüm ana tablolarda `created_at/updated_at`, silinebilirlerde `deleted_at`.

## Kimlik ve yetki
- `users` (ad, e-posta, telefon, parola, e-posta doğrulama kodu/zamanı, durum)
- `roles`, `permissions`, `model_has_roles` … (spatie)
- `consents` (user_id, tür: kvkk|acik_riza|etk|cerez, sürüm, ip, zaman)

## Katalog
- `categories`
- `courses` (tür: `online|in_person`, başlık, slug, özet, açıklama, fiyat, kapak, eğitmen, durum, kontenjan, SEO alanları)
- `course_sections`, `lessons` (video_provider, video_ref, süre, önizleme mi), `lesson_attachments`
- `quizzes`, `quiz_questions`, `quiz_options`, `quiz_attempts`
- `course_sessions` (in_person oturum: tarih, saat, mekân, kontenjan, `waitlist` açık mı)
- `consulting_packages` (ad, görüşme sayısı, süre dk, fiyat, geçerlilik günü)
- `subscription_plans` (ad, dönem: aylık|yıllık, fiyat, kapsamdaki kurslar/kategoriler)
- `books` (tanıtım: kapak, özet, dış bağlantı yok)

## Satış
- `carts`, `cart_items` · `orders` (numara, durum, toplam, kupon, ödeme yöntemi, fatura bilgisi)
- `order_items` (ürün morph, birim fiyat, adet) · `payments` (sağlayıcı, referans, durum, ham yanıt)
- `bank_transfers` (order_id, dekont, onaylayan, zaman) · `coupons`, `coupon_redemptions`
- `invoices` (ilk sürümde manuel numara/PDF yükleme alanı)

## Erişim ve ilerleme
- `enrollments` (user, ürün morph, kaynak: satın_alma|abonelik|manuel, başlangıç, bitiş, durum)
- `lesson_progress` · `subscriptions` (user, plan, başlangıç, bitiş, durum, yenileme) · `consulting_credits` (user, paket, kalan hak, bitiş)

## Etkinlik
- `tickets` (enrollment/order_item, session_id, kod, QR, durum) · `attendances` · `waitlists`

## Danışmanlık
- `availability_rules`, `availability_exceptions` (eğitmen müsaitliği)
- `appointments` (user, credit_id, başlangıç, bitiş, durum, toplantı bağlantısı, zoom_meeting_id) — çift kayıt DB'de `unique(instructor_id, starts_at)` ile engellenir

## İçerik ve etkileşim
- `reviews`, `questions` + `answers` (Soru-Cevap, moderasyon durumu) · `certificates` (numara, user, kurs, pdf yolu, doğrulama kodu)
- `pages` (yasal metinler, sürümlü) · `faqs` · `home_blocks` (tür, sıra, ayar JSON) · `menus` (gerekirse)
- `contact_messages` · `newsletter_subscribers`

## Sistem
- `settings` (anahtar/değer; modül anahtarları, satıcı unvanı, banka bilgisi vb.) · `text_overrides` (Site Metinleri)
- `notification_logs` (kanal, alıcı, şablon, durum) · `ops_logs`
- Laravel: `jobs`, `failed_jobs`, `cache`, `cache_locks`, `sessions`, `password_reset_tokens`, `migrations`

## Kritik kısıtlar
- `unique(orders.number)`, `unique(payments.provider, provider_reference)` (idempotent callback)
- `unique(tickets.code)`, `unique(certificates.verification_code)`
- Kontenjan düşümü `lockForUpdate` ile transaction içinde
