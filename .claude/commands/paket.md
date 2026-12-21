---
description: Paylaşımlı hosting için yayın paketi üretir (.tar.gz/zip)
argument-hint: [a|b]  (dizin yerleşimi, varsayılan b)
---
1. `php artisan test` ve `npm run build` çalıştır; hata varsa dur ve raporla.
2. `scripts/build-package.ps1` (veya `.sh`) betiğini `DEPLOY_LAYOUT=$ARGUMENTS` (boşsa `b`) ile çalıştır.
3. Paketi kontrol et: `vendor/` (dev hariç) var; `node_modules/`, `.env`, `tests/`, `docs/`, `design/`, `.git` yok; `public/build/manifest.json` var; `bootstrap/cache` boş; `storage` iskeleti var.
4. Önceki sürümden bu yana değişen dosyaları ve yeni migration'ları listele.
5. `docs/08-yayina-alma-cpanel.md` › "Güncelleme yayını" adımlarını bu sürüme özel kısa kontrol listesi olarak yaz (hangi klasörler, migration var mı, ops çağrıları).
Staging olmadığı için paket doğrudan canlıya gider: listeye "yüklemeden sonra `.env` adresi 403 vermeli" ve geri alma (önceki paket yedeği) adımını ekle.
Sunucuya kendin yükleme yapma; yüklemeyi kullanıcı yapar.
