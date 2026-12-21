<?php

namespace App\Console\Commands;

use App\Services\Texts\TextIndex;
use Illuminate\Console\Command;

/**
 * lang/site-texts.json dizinini yeniden üretir (Yönetim › Site Metinleri listesi).
 * Yeni bir __('…') metni eklendiğinde çalıştırın; test, dizinin güncel olduğunu denetler.
 */
class ScanTexts extends Command
{
    protected $signature = 'morfik:texts-scan {--check : Yazmadan, dizin güncel değilse hata ver}';

    protected $description = 'Düzenlenebilir site metinlerinin dizinini (lang/site-texts.json) üretir';

    public function handle(): int
    {
        $index = TextIndex::scan();
        $json = json_encode($index, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";

        if ($this->option('check')) {
            $current = is_file(TextIndex::path()) ? file_get_contents(TextIndex::path()) : '';
            if (str_replace("\r\n", "\n", (string) $current) !== $json) {
                $this->error('lang/site-texts.json güncel değil: php artisan morfik:texts-scan');

                return self::FAILURE;
            }
            $this->info(count($index).' metin, dizin güncel.');

            return self::SUCCESS;
        }

        file_put_contents(TextIndex::path(), $json);
        $this->info(count($index).' metin dizine yazıldı: lang/site-texts.json');

        return self::SUCCESS;
    }
}
