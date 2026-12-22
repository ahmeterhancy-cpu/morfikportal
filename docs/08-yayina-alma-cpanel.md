# 08 — Yayına alma (cPanel, SSH'sız, staging'siz)

> **Güncel ve ayrıntılı rehber: [`13-yayina-alma-adim-adim.md`](13-yayina-alma-adim-adim.md).** Bu sayfa özet ilkelerdir; ilk yönetici hesabı (`OPS_ADMIN_PASSWORD`), bakım modunda gizli giriş adresi (`OPS_MAINTENANCE_SECRET`) ve kurulum sonrası `bootstrap/cache/config.php` silme adımı orada.

Ayrıntılı kullanıcı talimatı Faz 14'te `docs/13`'e yazılır. Burada ilkeler var.

## Paket oluşturma
`/paket b` → `scripts/build-package.ps1` (`DEPLOY_LAYOUT=a|b`). Paket: `vendor/` (dev hariç), `public/build`, `database/seeders/{data,images}`; hariç: `.env`, `tests`, `docs`, `design`, `node_modules`, `.git`. Çıktı `deploy/` altında `.zip` (cPanel File Manager "Extract" ile açılır); veritabanı dökümü gerekirse ayrı `.sql.gz` (public_html altına konmaz).

## Staging olmadığı için ilk yükleme sırası
1. `scripts/kontrol.php`'yi hosting'de bir kez çalıştır: PHP 8.3, eklentiler, `exec/proc_open/symlink` durumu, `mod_rewrite`.
2. cPanel: PHP 8.3 seç, MySQL veritabanı + kullanıcı oluştur, SMTP e-postası aç.
3. Paketi `.tar.gz` olarak yükle, "Extract" ile aç; Yöntem B yerleşimi (`~/morfikportal` + `public_html`).
4. `.env` oluştur: `APP_ENV=production`, `APP_DEBUG=false`, `MAIL_MAILER=log`, `PAYMENT_DRIVER=fake` (yani ödeme kapalı), `OPS_TOKEN`, `OPS_ALLOWED_IPS`.
5. **Hemen `/_ops/down`** (site bakım modunda; ziyaretçi görmez).
6. `/_ops/migrate`, `/_ops/seed-required`, `/_ops/make-admin`, `/_ops/optimize`, `/_ops/health`.
7. Tarayıcıda `https://morfikportal.com/.env` → **403** gelmeli. İniyorsa `.htaccess` çalışmıyor; hemen sil.
8. Cron (iki satır, 8.3 yolu açık): her dakika `schedule:run` ve `queue:work --stop-when-empty --max-time=50`.
9. SMTP bilgilerini gir, `MAIL_MAILER=smtp`, kendine test e-postası. 
10. Yasal metinler yayımlanıp ödeme testi onaylanınca `/_ops/up`, `PAYMENT_DRIVER=tiko`.
11. `OPS_TOKEN` boşalt.

## Güncelleme yayını
Önce mevcut `~/morfikportal` yedeğini al (geri alma için), yeni paketi üzerine aç (`.env`, `public/uploads` ve `storage/app/private` korunur; sonuncusunda havale dekontları, sertifika PDF'leri ve satılan dijital ürün dosyaları vardır, klasörü asla silme/boşaltma), yeni migration varsa `/_ops/migrate`, `/_ops/optimize-clear` + `/_ops/optimize`, `/_ops/queue-restart`. Geri alma: yedeği geri koy; migration geri alma gerekiyorsa önce DB yedeği.

## Notlar
- Alt klasöre kurulum yok (kök dizin).
- `config:cache` yerelde üretilmez.
- Turhost bingbot/YandexBot'a 406 veriyorsa hosting'e bildir.
- Parola sıfırlama dahil tüm e-postalar kuyrukta; SMTP hatası `failed_jobs`'a düşer.
