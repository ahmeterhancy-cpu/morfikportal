# 13 — Yayına alma, adım adım (Turhost cPanel, SSH yok, staging yok)

Bu rehber teknik bilgi gerektirmeyecek şekilde yazıldı. Her adımın sonunda "Beklenen sonuç" var; olmuyorsa bir sonraki adıma geçmeyin, en alttaki **Sorun giderme**ye bakın.

> **Önemli:** Staging (deneme sitesi) yok. Bu yüzden site ilk yüklemede **bakım modunda** açılır, sizden başkası göremez. Yasal metinler yayımlanana kadar **kayıt ve ödeme zaten kapalı** kalır. Her şey hazır olunca bakım modu kapatılır.

---

## 0. Başlamadan önce hazır olması gerekenler
- [ ] Turhost cPanel giriş bilgileri
- [ ] `morfikportal.com` alan adı hosting hesabına bağlı ve HTTPS (SSL) açık
- [ ] Hosting'de PHP **8.3** seçilebiliyor (Adım 2)
- [ ] Bir e-posta kutusu: örn. `bilgi@morfikportal.com` (SMTP bilgileri için)
- [ ] Yasal metinler (KVKK, Gizlilik, Çerez, Mesafeli Satış, Ön Bilgilendirme, İade, Açık Rıza) hazır
- [ ] Bilgisayarınızda proje klasörü (`F:\Yazılımlar\morfikportal`) ve PHP/Composer/Node kurulu (paketi siz üreteceksiniz)

## 1. Yayın paketini üretin (bilgisayarınızda)
1. Claude Code'da `/paket b` yazın (ya da PowerShell'de proje klasöründe: `$env:DEPLOY_LAYOUT='b'; .\scripts\build-package.ps1`).
2. Bitince `deploy\morfik-<tarih>-<kod>-b.zip` oluşur (≈ 19 MB).
3. **Uygulama anahtarı üretin** (sunucuda komut çalıştıramadığımız için burada üretiyoruz). PowerShell:
   ```powershell
   php artisan key:generate --show
   ```
   Çıkan `base64:...` satırını kopyalayıp güvenli bir yere kaydedin. **Bu anahtarı kaybetmeyin ve bir daha değiştirmeyin**; oturumlar ve şifreli veriler ona bağlıdır.

**Beklenen sonuç:** zip dosyası var, `base64:` ile başlayan bir anahtarınız var.

## 2. cPanel hazırlığı
1. **Select PHP Version** (veya "PHP Sürümünü Seç"): `morfikportal.com` için **8.3** seçin. Eklentilerde şunlar açık olmalı: `pdo_mysql, mbstring, openssl, tokenizer, xml, ctype, json, bcmath, fileinfo, gd, intl, zip, curl, dom`.
2. **MySQL® Databases**: yeni veritabanı (örn. `kullanici_morfik`), yeni kullanıcı (güçlü parola) oluşturup **kullanıcıyı veritabanına ekleyin → "ALL PRIVILEGES"**. Veritabanı adı, kullanıcı adı ve parolayı not edin.
3. **Email Accounts**: `bilgi@morfikportal.com` kutusunu oluşturun; Connect Devices ekranından **SMTP sunucu adı ve portu**nu (genelde `mail.morfikportal.com`, 465/587) not edin.

## 3. Dosyaları yükleyin
1. **File Manager** → ana dizin (`/home/KULLANICI/`) altına zip'i yükleyin.
2. Zip'e sağ tıklayıp **Extract** (ana dizine) deyin. Şu iki klasör oluşmalı:
   - `/home/KULLANICI/morfik/` → uygulamanın kendisi (**internetten erişilemeyen** yer)
   - `/home/KULLANICI/public_html/` → sitenin dışarıya açılan kısmı (içinde `index.php`, `build`, `uploads`)
   > `public_html` içinde zaten bir şey varsa (varsayılan karşılama sayfası) onu silin/yedekleyin.
3. Zip dosyasını sunucudan **silin** (`public_html` altında kalmamalı).
4. `/home/KULLANICI/morfik/storage` ve `/home/KULLANICI/morfik/bootstrap/cache` klasörlerinin izni **755** (yazılabilir) olmalı; sorun çıkarsa 775.

**Beklenen sonuç:** `public_html/index.php` ve `morfik/vendor/` mevcut.

## 4. `.env` dosyasını oluşturun
1. File Manager'da `/home/KULLANICI/morfik/` içinde **New File** → `.env`.
2. İçeriğini aşağıdaki gibi doldurun (proje klasöründeki `.env.production.example` dosyası şablondur):

```
APP_NAME="Morfik Portal"
APP_ENV=production
APP_KEY=base64:ADIM1DEKI_ANAHTAR
APP_DEBUG=false
APP_URL=https://morfikportal.com
APP_TIMEZONE=Asia/Famagusta
APP_LOCALE=tr
APP_FALLBACK_LOCALE=tr

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=ADIM2DEKI_VERITABANI
DB_USERNAME=ADIM2DEKI_KULLANICI
DB_PASSWORD=ADIM2DEKI_PAROLA

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=log
MAIL_FROM_ADDRESS="bilgi@morfikportal.com"
MAIL_FROM_NAME="Morfik Portal"

PAYMENT_DRIVER=fake
VIDEO_PROVIDER=bunny
MEETING_DRIVER=manual
WHATSAPP_DRIVER=log

# Yalnız kurulum süresince; iş bitince hepsini BOŞALTIN
OPS_TOKEN=UZUN_RASTGELE_BIR_DIZE_EN_AZ_32_KARAKTER
OPS_ALLOWED_IPS=SIZIN_EV_VEYA_OFIS_IP_ADRESINIZ
OPS_ADMIN_EMAIL=siz@ornek.com
OPS_ADMIN_PASSWORD=GECICI_GUCLU_PAROLA_EN_AZ_10
OPS_ADMIN_NAME="Adınız Soyadınız"
OPS_MAINTENANCE_SECRET=gizli-giris-adresi-2026
```
- IP adresinizi `ifconfig.me` sitesinden öğrenin. Ev/ofis interneti değişirse güncelleyin.
- `MAIL_MAILER=log` ilk aşamada e-postaların **gönderilmeyip kaydedilmesi** demektir (güvenli başlangıç). SMTP'yi Adım 8'de açacağız.
- `PAYMENT_DRIVER=fake` ödeme **kapalı** demektir; canlı ödeme Adım 9'da.

## 5. Kontrol: dosya gizliliği
Tarayıcıda `https://morfikportal.com/.env` adresini açın. **403 veya 404 gelmeli.** Dosya iniyor veya içeriği görünüyorsa **hemen** `public_html` içindeki dosyaları silin ve bana bildirin.

## 6. Sunucuda kurulum (`/_ops` çağrıları)
SSH olmadığı için kurulum adımları özel adreslerle yapılır. PowerShell'de (IP'niz yukarıda izinli olmalı), `TOKEN` yerine `.env`deki `OPS_TOKEN` değerini yazın:

```powershell
$h = @{ 'X-Ops-Token' = 'TOKEN' }
$u = 'https://morfikportal.com/_ops'

Invoke-RestMethod -Method Post -Headers $h "$u/down"            # 1) siteyi bakım moduna al
Invoke-RestMethod -Method Post -Headers $h "$u/migrate"         # 2) tabloları oluştur
Invoke-RestMethod -Method Post -Headers $h "$u/seed-required"   # 3) roller, ayarlar, sayfa iskeletleri, görseller
Invoke-RestMethod -Method Post -Headers $h "$u/make-admin"      # 4) ilk yönetici hesabını oluştur
Invoke-RestMethod -Method Post -Headers $h "$u/optimize"        # 5) önbellekleri üret
Invoke-RestMethod -Method Get  -Headers $h "$u/health"          # 6) kontrol
```
Her çağrı `"ok": true` döndürmeli. `health` çıktısında `"database": "ok"`, `"storage_writable": true`, `"uploads_writable": true`, `"config_cached": true` görün.

**Beklenen sonuç:** Site herkese "Bakım çalışması" gösterir. Siz `https://morfikportal.com/gizli-giris-adresi-2026` (`OPS_MAINTENANCE_SECRET` değeri) adresini bir kez açarsanız tarayıcınız siteyi görebilir hâle gelir.

## 7. Yönetim paneline girin ve içeriği hazırlayın
1. `https://morfikportal.com/gizli-giris-adresi-2026` adresini açın (bakım modunu sizin tarayıcınız için atlar), sonra `https://morfikportal.com/giris`.
2. `OPS_ADMIN_EMAIL` ve `OPS_ADMIN_PASSWORD` ile giriş yapın. **Hesabım → Parola** bölümünden parolanızı değiştirin.
3. **Yönetim › Ayarlar:** şirket unvanı, vergi bilgileri, iletişim, WhatsApp numarası, banka hesapları (IBAN), randevu kuralları, GA4 kimliği.
4. **Yönetim › Sayfalar:** Hakkımızda ve **yasal metinleri** yazıp **Yayımlandı** yapın. KVKK + Gizlilik yayımlanınca kayıt açılır; Mesafeli Satış + Ön Bilgilendirme + İade de yayımlanınca ödeme açılır. (`[... hazırlanacak]` yer tutuculu metin sistem tarafından yayımlanmaz.)
5. **Yönetim › Ana Sayfa Blokları:** başlıkları gerçek metinle değiştirin.
6. Kurs, etkinlik, danışmanlık paketi, abonelik planı, kupon ve kitap içeriğini girin (`docs/kilavuz/yonetim-kilavuzu.pdf`).
7. Yönetim › **Site Metinleri**'nden gerekirse sabit metinleri düzeltin.

## 8. Zamanlanmış görevler (cron) ve e-posta
1. cPanel → **Cron Jobs**. İki satır ekleyin; "Her dakika" (`* * * * *`). PHP yolunu **kendi hosting'inize göre** yazın (bilmiyorsanız `scripts/kontrol.php` dosyasını bir kez çalıştırın; çıktıdaki `PHP_BINARY` ipucuna bakın, çoğunlukla `/usr/local/bin/ea-php83` veya `/opt/cpanel/ea-php83/root/usr/bin/php`):
   ```
   * * * * * /usr/local/bin/ea-php83 /home/KULLANICI/morfik/artisan schedule:run >> /dev/null 2>&1
   * * * * * /usr/local/bin/ea-php83 /home/KULLANICI/morfik/artisan queue:work --stop-when-empty --max-time=50 >> /dev/null 2>&1
   ```
2. 2-3 dakika sonra `health` çağrısını tekrarlayın: `"cron_ok": true` olmalı.
3. SMTP'yi açın: `.env`de `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME` (465 için `smtps`, 587 için `smtp` + `tls`) değerlerini girin → `optimize` çağırın.
4. Test: sitede yeni bir test hesabıyla **Parolamı unuttum** deneyin; e-posta gelmeli. Gelmezse `Yönetim` değil sunucudaki `storage/logs/laravel.log` ve `failed_jobs` tablosuna bakın (Sorun giderme).

## 9. Ödeme (Tiko) — yalnız Tiko bilgileri geldikten sonra
Tiko geliştirici dokümanı ve anahtarları gelmeden **bu adım yapılmaz** (`docs/06`, `docs/11` #2). Hazır olunca:
1. Tiko panelinde bildirim (callback) adresi: `https://morfikportal.com/odeme/bildirim`.
2. `.env`: Tiko anahtarları + `CSP_EXTRA_FRAME` / `CSP_EXTRA_FORM` (Tiko ödeme alan adı) + önce `TIKO_TEST_MODE=1`, `PAYMENT_DRIVER=tiko` → `optimize`.
3. **Küçük tutarlı bir test ürünüyle** kendiniz bir ödeme yapın; sipariş "Ödendi" olmalı, erişim açılmalı. Sonra `TIKO_TEST_MODE=0`.

## 10. Diğer entegrasyonlar (hazır olduklarında)
- **Video:** Bunny/Vimeo/YouTube — derste sağlayıcı ve video kimliğini seçin. Bunny için `.env`: `BUNNY_LIBRARY_ID`, `BUNNY_TOKEN_KEY`.
- **Zoom:** `MEETING_DRIVER=zoom` + `ZOOM_ACCOUNT_ID/CLIENT_ID/CLIENT_SECRET` (Server-to-Server OAuth uygulaması). Anahtar yoksa randevu bağlantısı elle girilir.
- **WhatsApp:** Meta Business'ta şablonları onaylatın → `WHATSAPP_DRIVER=cloud`, `WHATSAPP_PHONE_ID`, `WHATSAPP_TOKEN` → Yönetim › Ayarlar › "WhatsApp şablonları"na şablon adlarını yazın.

## 11. Yayına çıkış (bakım modunu kapatma)
`docs/12-test-ve-kabul.md` kontrol listesini baştan sona işaretleyin. Sonra **bu sırayla**:
1. Önbellekleri tazeleyin ve kuyruğu yeniden başlatın (token hâlâ açıkken):
   ```powershell
   Invoke-RestMethod -Method Post -Headers $h "$u/optimize"
   Invoke-RestMethod -Method Post -Headers $h "$u/queue-restart"
   ```
2. Siteyi herkese açın:
   ```powershell
   Invoke-RestMethod -Method Post -Headers $h "$u/up"
   ```
3. **Kurulum sırlarını kapatın:** `.env`de şu satırların değerini **boşaltın**: `OPS_TOKEN`, `OPS_ALLOWED_IPS`, `OPS_ADMIN_EMAIL`, `OPS_ADMIN_PASSWORD`, `OPS_MAINTENANCE_SECRET`.
4. **Ardından mutlaka** File Manager'da `morfik/bootstrap/cache/config.php` dosyasını **silin**. (Adım 1'deki `optimize` ayarları önbelleğe aldığı için, bu dosya silinmezse `.env`deki değişiklik uygulanmaz ve ops adresi açık kalır.)
5. Doğrulayın: `https://morfikportal.com/_ops/health` **404** vermeli. Sitenin ana sayfası açılmalı.

**Bitti.** Site yayında: `https://morfikportal.com`.

> İleride `.env`yi her değiştirdiğinizde (ör. SMTP, Tiko) ops'u geçici açıp `optimize` çağırmak yerine, sadece `bootstrap/cache/config.php` dosyasını silmeniz yeterlidir; uygulama `.env`yi doğrudan okur.

---

## Güncelleme yayını (sonraki sürümler)
1. Mevcut `/home/KULLANICI/morfik` klasörünün **yedeğini** alın (File Manager → Compress) ve veritabanını phpMyAdmin'den dışa aktarın.
2. Yeni paket migration içeriyorsa `.env`ye geçici `OPS_TOKEN` + `OPS_ALLOWED_IPS` yazın ve `morfik/bootstrap/cache/config.php` dosyasını silin. Migration yoksa ops'a gerek yoktur.
3. Yeni zip'i yükleyip **ana dizine** açın (üzerine yazar). `.env` ve `public_html/uploads` zip'te olmadığından **korunur**.
4. `/_ops/migrate` (yeni tablo varsa), ardından `bootstrap/cache/config.php` ve `bootstrap/cache/routes-v7.php` dosyalarını silin (varsa), `/_ops/queue-restart`.
5. Siteyi gezip kontrol edin; `OPS_TOKEN`'ı tekrar boşaltıp `config.php`'yi tekrar silin.
6. **Geri alma:** sorun olursa `morfik` klasörünü yedekten geri koyun; migration geri alınması gerekiyorsa önce veritabanı yedeğini içe aktarın.

## Sorun giderme
| Belirti | Neden / Çözüm |
|---|---|
| Her sayfada **500** | `.env` yok/yanlış, `APP_KEY` boş, `storage` yazılamıyor. `morfik/storage/logs/laravel.log` son satırına bakın. |
| `APP_KEY` hatası | Adım 1.3'teki anahtarı `.env`ye yazıp `/_ops/optimize-clear` + `optimize`. |
| Ana sayfa açılıyor ama diğer sayfalar **404** | `.htaccess` çalışmıyor (mod_rewrite). `public_html/.htaccess` dosyasının var olduğunu kontrol edin; yoksa zip'ten yeniden çıkarın. |
| `/.env` indirilebiliyor | **Acil:** `.env`yi `public_html` dışında tutun; dosyalar yanlış yere açılmış. |
| `/_ops/...` **404** | `OPS_TOKEN` boş (kapalı) → `.env`yi doldurup `optimize`. **403** → token ya da IP yanlış. **429** → çok yanlış deneme, 15 dk bekleyin. |
| `/_ops/migrate` zaman aşımı | Veritabanı boş olduğundan ilk kurulumda sorun olmaz; olursa cPanel'de phpMyAdmin'den veritabanını silip yeniden deneyin. |
| E-posta gitmiyor | `MAIL_MAILER` hâlâ `log` mu? SMTP bilgileri doğru mu? Cron çalışıyor mu (`cron_ok`)? `failed_jobs` tablosuna bakın. Parola sıfırlama kuyruğa alınır; hata kullanıcıya görünmez. |
| "Kayıt şu an kapalı" | KVKK ve Gizlilik **Yayımlandı** değil (Yönetim › Sayfalar). |
| "Satın alma şu an kapalı" | Mesafeli Satış, Ön Bilgilendirme, İade yayımlanmamış. |
| Yüklenen görsel görünmüyor | `public_html/uploads` yazılabilir mi (755/775)? `health` → `uploads_writable`. |
| Bing/Yandex taramıyor | Turhost bot isteklerine 406 verebilir; hosting desteğine bildirin. |
