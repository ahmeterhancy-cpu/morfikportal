<?php

namespace App\Services\Imports;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * İçe aktarma şablonu: başlık eşleme → satır doğrulama (önizleme, yazmaz) → onayda yeniden doğrulayıp
 * yalnız geçerli satırları tek transaction'da yazar.
 */
abstract class Importer
{
    /**
     * Kanonik sütun => [label, aliases]. Başlıklar ImportValue::key ile karşılaştırılır.
     *
     * @return array<string, array{label: string, aliases: list<string>}>
     */
    abstract public function columns(): array;

    /** @return list<list<string>> en az biri bulunması gereken sütun grupları */
    abstract public function requiredColumns(): array;

    /** @return array{0: list<string>, 1: list<list<string>>} örnek dosya başlıkları ve satırları */
    abstract public function sample(): array;

    /** @return array<string, string> önizleme hücre anahtarı => başlık */
    abstract public function previewColumns(): array;

    /** @param  list<ImportRow>  $rows */
    abstract protected function analyze(array $rows, User $actor, array $context): void;

    /** @param  list<ImportRow>  $rows  yalnız geçerli satırlar */
    abstract protected function write(array $rows, User $actor, array $context, array $options): ImportResult;

    /** Transaction kapandıktan sonra (ör. kuyruğa e-posta). */
    protected function afterCommit(ImportResult $result, array $context, array $options): void {}

    /**
     * @param  list<string>  $headers
     * @return array{map: array<int, string>, unknown: list<string>, missing: list<string>}
     */
    public function mapHeaders(array $headers): array
    {
        $lookup = [];
        foreach ($this->columns() as $key => $def) {
            foreach ([$key, $def['label'], ...$def['aliases']] as $alias) {
                $lookup[ImportValue::key($alias)] ??= $key;
            }
        }

        $map = $unknown = [];
        foreach ($headers as $i => $header) {
            $key = $lookup[ImportValue::key((string) $header)] ?? null;
            if ($key === null || in_array($key, $map, true)) {
                if (trim((string) $header) !== '') {
                    $unknown[] = (string) $header;
                }

                continue;
            }
            $map[$i] = $key;
        }

        $missing = [];
        foreach ($this->requiredColumns() as $group) {
            if (array_intersect($group, $map) === []) {
                $missing[] = implode(' / ', array_map(fn ($k) => $this->columns()[$k]['label'], $group));
            }
        }

        return ['map' => $map, 'unknown' => $unknown, 'missing' => $missing];
    }

    /** @param  list<array{line: int, values: list<string>}>  $rows */
    public function preview(array $headers, array $rows, User $actor, array $context): ImportPreview
    {
        $mapping = $this->mapHeaders($headers);
        $items = [];
        foreach ($rows as $row) {
            $values = [];
            foreach ($mapping['map'] as $i => $key) {
                $values[$key] = trim((string) ($row['values'][$i] ?? ''));
            }
            $items[] = new ImportRow((int) $row['line'], $values, array_map('strval', $row['values']));
        }

        $this->analyze($items, $actor, $context);

        return new ImportPreview($items, $mapping['unknown'], $this->previewColumns());
    }

    public function commit(array $headers, array $rows, User $actor, array $context, array $options = []): ImportResult
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(120);
        }

        $preview = $this->preview($headers, $rows, $actor, $context);
        $valid = array_values(array_filter($preview->rows, fn (ImportRow $r) => $r->ok()));

        $result = DB::transaction(fn () => $this->write($valid, $actor, $context, $options));
        $result->skipped = $preview->errorCount();
        foreach ($valid as $row) {
            foreach ($row->warnings as $warning) {
                $result->note(__('Satır :n: :m', ['n' => $row->line, 'm' => $warning]));
            }
        }

        $this->afterCommit($result, $context, $options);

        return $result;
    }
}
