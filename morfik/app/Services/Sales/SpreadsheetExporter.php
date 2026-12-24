<?php

namespace App\Services\Sales;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * XLSX (çok sayfalı) veya CSV indirme (openspout, saf PHP). CSV'de sayfalar alt alta yazılır.
 * Satırlar iterable verilebilir (büyük listelerde lazy()).
 */
class SpreadsheetExporter
{
    /** @param array<string, iterable<array<int, mixed>>> $sheets sayfa adı => satırlar (ilk satır başlık) */
    public function download(string $name, array $sheets, string $format = 'xlsx'): StreamedResponse
    {
        $csv = $format === 'csv';

        return response()->streamDownload(function () use ($sheets, $csv) {
            $w = $csv ? new CsvWriter : new XlsxWriter;
            $w->openToFile('php://output');
            $first = true;
            foreach ($sheets as $title => $rows) {
                if ($csv) {
                    if (count($sheets) > 1) {
                        if (! $first) {
                            $w->addRow(Row::fromValues([]));
                        }
                        $w->addRow(Row::fromValues([$title]));
                    }
                } else {
                    $sheet = $first ? $w->getCurrentSheet() : $w->addNewSheetAndMakeItCurrent();
                    $sheet->setName(mb_substr(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $title), 0, 31));
                }
                foreach ($rows as $row) {
                    $w->addRow(Row::fromValues(array_map(fn ($v) => $v ?? '', array_values($row))));
                }
                $first = false;
            }
            $w->close();
        }, $name.($csv ? '.csv' : '.xlsx'), ['Content-Type' => $csv ? 'text/csv; charset=UTF-8' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
