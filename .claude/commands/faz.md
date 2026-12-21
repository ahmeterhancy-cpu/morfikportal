---
description: Yol haritasındaki bir fazı başlatır (ör. /faz 3)
argument-hint: <faz numarası>
---
Faz $ARGUMENTS üzerinde çalışacağız.

1. `CLAUDE.md`'yi ve `docs/10-yol-haritasi.md` içindeki "Faz $ARGUMENTS" bölümünü oku. Bölümde adı geçen `docs/` dosyalarını ve onaylı tasarım ekranlarını (`design/screens`, `design/html`; eşleme `docs/04`) incele.
2. `docs/ilerleme.md`'de önceki fazların notlarını ve `docs/11-acik-konular.md`'yi oku.
3. İşi görev listesiyle küçük adımlara böl, kısa plan göster. Kullanıcı "tüm fazları sırayla yap" demişse onay bekleme.
4. Uygularken: tek responsive görünüm, token'lardan stil, yer tutucuyu koda gömmeme, `__()` ile sarılı metinler, paylaşımlı hosting kısıtları (CLAUDE.md).
5. Bitirince: `php artisan test` ve `npm run build` çalıştır; görsel sayfalar için `/tasarim-kontrol`; `docs/ilerleme.md`'ye "Faz $ARGUMENTS" başlığıyla yapılanları, varsayımları, kalan işleri yaz; commit at (push yok).
6. Açık sorular varsa biriktir, faz sonunda tek liste hâlinde sor.
