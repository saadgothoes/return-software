<?php

namespace App\Services;

use Illuminate\Support\Facades\Date;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams rows as a CSV download that opens directly in Microsoft Excel
 * and imports into Google Sheets.
 */
class CsvExport
{
    /**
     * @param  array<int, string>  $headings
     * @param  iterable<int, array<int, string|int|float|null>>  $rows
     */
    public function download(string $name, array $headings, iterable $rows): StreamedResponse
    {
        $filename = $name.'-'.Date::now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($headings, $rows): void {
            $output = fopen('php://output', 'w');

            /* The byte-order mark makes Excel read the file as UTF-8. */
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headings, ',', '"', '');

            foreach ($rows as $row) {
                fputcsv($output, array_map($this->safeCell(...), $row), ',', '"', '');
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Spreadsheets run cells starting with = + - @ as formulas, so a scanned QR
     * or a note could otherwise execute code when the file is opened.
     */
    private function safeCell(string|int|float|null $value): string|int|float
    {
        if ($value === null) {
            return '';
        }

        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
