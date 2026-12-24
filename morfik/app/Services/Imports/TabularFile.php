<?php

namespace App\Services\Imports;

use OpenSpout\Reader\XLSX\Reader as XlsxReader;

/**
 * CSV veya XLSX dosyasını başlık + satırlara çevirir. Tek istekte, bellekte çalışır (paylaşımlı hosting).
 * CSV: UTF-8 (BOM'lu/BOM'suz), UTF-16 (Excel "Unicode metin") veya Windows-1254; ayraç ; , veya sekme otomatik.
 */
final class TabularFile
{
    public const MAX_ROWS = 2000;

    /**
     * @return array{headers: list<string>, rows: list<array{line: int, values: list<string>}>}
     *
     * @throws ImportFileException
     */
    public static function read(string $path, string $extension, int $maxRows = self::MAX_ROWS): array
    {
        $records = strtolower($extension) === 'xlsx' ? self::xlsx($path) : self::csv($path);

        $headers = null;
        $rows = [];
        foreach ($records as $line => $values) {
            $values = array_map(fn ($v) => trim((string) $v), $values);
            if (implode('', $values) === '') {
                continue;
            }
            if ($headers === null) {
                $headers = $values;

                continue;
            }
            if (count($rows) >= $maxRows) {
                throw new ImportFileException(__('Dosyada en çok :n veri satırı olabilir. Dosyayı bölerek yükleyin.', ['n' => $maxRows]));
            }
            $rows[] = ['line' => $line, 'values' => $values];
        }

        if ($headers === null) {
            throw new ImportFileException(__('Dosya boş.'));
        }
        if ($rows === []) {
            throw new ImportFileException(__('Dosyada başlık satırından sonra veri yok.'));
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    /** @return iterable<int, list<string>> satır no => hücreler */
    private static function csv(string $path): iterable
    {
        $content = (string) @file_get_contents($path);
        if (str_starts_with($content, "\xFF\xFE") || str_starts_with($content, "\xFE\xFF")) {
            $content = mb_convert_encoding(substr($content, 2), 'UTF-8', str_starts_with($content, "\xFF\xFE") ? 'UTF-16LE' : 'UTF-16BE');
        }
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1254'); // Türkçe Excel varsayılanı
        }
        if (str_contains($content, "\0")) {
            throw new ImportFileException(__('Dosya okunamadı. CSV (UTF-8) veya XLSX yükleyin.'));
        }

        $delimiter = self::delimiter(strtok($content, "\n") ?: '');
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $records = [];
        $line = 0;
        while (($data = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $line++;
            $records[$line] = array_map(fn ($v) => (string) $v, $data);
        }
        fclose($handle);

        return $records;
    }

    private static function delimiter(string $firstLine): string
    {
        $outside = preg_replace('/"[^"]*"/', '', $firstLine) ?? $firstLine;
        $counts = [';' => substr_count($outside, ';'), ',' => substr_count($outside, ','), "\t" => substr_count($outside, "\t")];
        arsort($counts);

        return reset($counts) > 0 ? (string) array_key_first($counts) : ',';
    }

    /** @return iterable<int, list<string>> */
    private static function xlsx(string $path): iterable
    {
        $reader = new XlsxReader;
        try {
            $reader->open($path);
        } catch (\Throwable) {
            throw new ImportFileException(__('XLSX dosyası açılamadı.'));
        }

        $records = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $line => $row) {
                    $records[(int) $line] = array_map(self::cell(...), $row->toArray());
                    if (count($records) > self::MAX_ROWS + 50) {
                        break;
                    }
                }
                break; // yalnız ilk sayfa
            }
        } catch (\Throwable) {
            throw new ImportFileException(__('XLSX dosyası okunamadı.'));
        } finally {
            $reader->close();
        }

        return $records;
    }

    private static function cell(mixed $value): string
    {
        return match (true) {
            $value === null => '',
            is_bool($value) => $value ? '1' : '0',
            is_int($value) => (string) $value,
            is_float($value) => str_replace('.', ',', rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.')),
            $value instanceof \DateInterval => $value->h + $value->d * 24 > 0
                ? sprintf('%d:%02d:%02d', $value->h + $value->d * 24, $value->i, $value->s)
                : sprintf('%d:%02d', $value->i, $value->s),
            $value instanceof \DateTimeInterface => (int) $value->format('Y') < 1901
                ? ((int) $value->format('G') > 0 ? $value->format('G:i:s') : (int) $value->format('i').':'.$value->format('s'))
                : $value->format('d.m.Y'),
            default => (string) $value,
        };
    }
}
