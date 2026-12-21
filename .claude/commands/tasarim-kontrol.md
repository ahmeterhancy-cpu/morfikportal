---
description: Kodlanan bir sayfayı 1440 ve 390 px'de onaylı tasarımla karşılaştırır (ör. /tasarim-kontrol Egitimler /egitimler)
argument-hint: <TasarımAdı> <rota>
---
Argümanlar: $ARGUMENTS (ilki tasarım adı, ikincisi rota). Eşleşmeyi `docs/04-sayfa-rota-haritasi.md` tablosundan al.

1. Yerel sunucu çalışmıyorsa `php -S 127.0.0.1:8196 server.php` ile başlat (demo verisi: `php artisan migrate:fresh --seed`).
2. Playwright ile (`npx playwright`, yoksa dev bağımlılığı) rotanın tam sayfa görüntüsünü al:
   - 1440 px → `storage/app/qa/<Ad>-desktop.png`
   - 390 px → `storage/app/qa/<Ad>-mobile.png`
   Gerekiyorsa demo öğrenci/yönetici oturumuyla.
3. `design/screens/` altındaki onaylı masaüstü ve mobil görüntülerle karşılaştır; ayrıntı için `design/html/<Ad>.html`.
4. Farkları listele: yerleşim, boşluk, yazı, renk, eksik bileşen, 390'da yatay taşma, kırık görsel, konsol hatası.
5. Düzelt, tekrar görüntü al. Bilinçli farkları `docs/ilerleme.md`'ye yaz.
