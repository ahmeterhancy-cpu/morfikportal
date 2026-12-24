<?php

namespace App\Services\Imports;

use App\Enums\ImportRowStatus;

/** Doğrulanmış satırlar + sayımlar. Hiçbir şey yazılmamıştır. */
final class ImportPreview
{
    /**
     * @param  list<ImportRow>  $rows
     * @param  list<string>  $unknownColumns  yok sayılan başlıklar
     * @param  array<string, string>  $columns  önizleme hücre anahtarı => başlık
     */
    public function __construct(public array $rows, public array $unknownColumns, public array $columns) {}

    /** @return array<string, int> durum değeri => satır sayısı */
    public function counts(): array
    {
        $counts = array_fill_keys(array_map(fn (ImportRowStatus $s) => $s->value, ImportRowStatus::cases()), 0);
        foreach ($this->rows as $row) {
            $counts[$row->state()->value]++;
        }

        return $counts;
    }

    public function total(): int
    {
        return count($this->rows);
    }

    public function validCount(): int
    {
        return count(array_filter($this->rows, fn (ImportRow $r) => $r->ok()));
    }

    public function errorCount(): int
    {
        return $this->total() - $this->validCount();
    }

    /** @return list<ImportRow> */
    public function errorRows(): array
    {
        return array_values(array_filter($this->rows, fn (ImportRow $r) => ! $r->ok()));
    }
}
