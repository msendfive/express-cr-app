<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SpreadsheetExporter
{
    /**
     * @param  string[]  $headings
     * @param  iterable<array>  $rows  tiap baris: array nilai berurutan sesuai $headings
     * @param  int[]  $rupiahColumns  nomor kolom (mulai 0) yang ditampilkan berformat Rupiah; nilainya tetap angka
     */
    public static function download(string $filename, string $title, array $headings, iterable $rows, array $rupiahColumns = []): StreamedResponse
    {
        $book = new Spreadsheet();
        $ws = $book->getActiveSheet();
        $ws->setTitle(mb_substr($title, 0, 31));

        $all = [$headings];
        foreach ($rows as $row) {
            $all[] = array_values($row);
        }

        foreach ($all as $r => $row) {
            foreach (array_values($row) as $c => $value) {
                $cell = Coordinate::stringFromColumnIndex($c + 1).($r + 1);
                if (is_string($value)) {
                    // Paksa teks agar No. Resi/kode berawalan 0 tidak berubah jadi angka
                    $ws->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
                } else {
                    $ws->setCellValue($cell, $value);
                }
            }
        }

        $last = Coordinate::stringFromColumnIndex(count($headings));
        $head = $ws->getStyle("A1:{$last}1");
        $head->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $head->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF173B67');
        $ws->freezePane('A2');
        foreach ($rupiahColumns as $i) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $ws->getStyle("{$col}2:{$col}".max(2, count($all)))->getNumberFormat()->setFormatCode('"Rp"#,##0.00');
        }
        foreach (range(1, count($headings)) as $i) {
            $ws->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
