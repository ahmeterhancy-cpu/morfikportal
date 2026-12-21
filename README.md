# Morfik Portal (morfikportal.com)

Online kurs, yüz yüze etkinlik, danışmanlık ve abonelik satan Türkçe eğitim platformu. Laravel 13, paylaşımlı cPanel hosting (SSH yok).

- Kurallar ve kararlar: [CLAUDE.md](CLAUDE.md)
- Dokümanlar: [docs/](docs/)
- İlerleme günlüğü: [docs/ilerleme.md](docs/ilerleme.md)

## Yerel geliştirme
```
composer install
npm install
php artisan migrate --seed
npm run dev
php -S 127.0.0.1:8196 server.php
```
Kod henüz yazılmadı; başlangıç paketi hazır. Başlamak için Claude Code'da `/faz 0`.
