# Morfik Portal (morfikportal.com)

Online kurs, yüz yüze etkinlik, danışmanlık ve abonelik satan Türkçe eğitim platformu. Laravel 13, paylaşımlı cPanel hosting (SSH yok).

- Kurallar ve kararlar: [CLAUDE.md](CLAUDE.md)
- Dokümanlar: [docs/](docs/) · ilerleme günlüğü: [docs/ilerleme.md](docs/ilerleme.md)
- **Yayına alma (adım adım):** [docs/13-yayina-alma-adim-adim.md](docs/13-yayina-alma-adim-adim.md)
- Yönetim kılavuzu: [docs/kilavuz/yonetim-kilavuzu.pdf](docs/kilavuz/yonetim-kilavuzu.pdf)

## Yerel geliştirme
```
composer install
npm install
copy .env.example .env      # sonra: php artisan key:generate
php artisan migrate --seed  # roller, ayarlar, içerik iskeleti + demo veri (yalnız yerelde)
npm run build               # veya npm run dev
php -S 127.0.0.1:8196 -t public server.php
php artisan test
```
Demo girişleri (yalnız yerel, parola `password`): `yonetici@demo.test`, `egitmen@demo.test`, `asistan@demo.test`, `ogrenci@demo.test`.

## Yayın paketi
`/paket b` (Claude Code) veya `$env:DEPLOY_LAYOUT='b'; .\scripts\build-package.ps1` → `deploy/morfik-*.zip`.
