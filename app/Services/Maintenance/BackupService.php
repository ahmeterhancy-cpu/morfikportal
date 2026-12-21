<?php

namespace App\Services\Maintenance;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Ifsnop\Mysqldump\Mysqldump;

/** Veritabanı yedeği (saf PHP, exec/mysqldump binary gerekmez). Yalnız MySQL/MariaDB; son N kopya tutulur. */
class BackupService
{
    public function __construct(private int $keep = 4) {}

    public function dir(): string
    {
        return storage_path('app/backups');
    }

    /** @return string|null oluşturulan dosyanın yolu; MySQL değilse null */
    public function run(): ?string
    {
        $config = config('database.connections.'.config('database.default'));
        if (! in_array($config['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            return null;
        }

        File::ensureDirectoryExists($this->dir());
        $file = $this->dir().'/db-'.now()->format('Ymd-His').'.sql.gz';

        $dump = new Mysqldump(sprintf('mysql:host=%s;port=%s;dbname=%s', $config['host'], $config['port'], $config['database']), $config['username'], (string) $config['password'], [
            'compress' => Mysqldump::GZIP, 'single-transaction' => true, 'add-drop-table' => true,
        ]);
        $dump->start($file);

        $this->prune();

        return $file;
    }

    /** En yeni $keep yedek kalır, eskileri silinir. @return int silinen dosya sayısı */
    public function prune(): int
    {
        $files = collect(File::glob($this->dir().'/db-*.sql.gz'))->sortDesc()->values();
        $old = $files->slice($this->keep);
        $old->each(fn ($f) => File::delete($f));

        return $old->count();
    }
}
