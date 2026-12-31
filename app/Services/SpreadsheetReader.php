<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * Turns an uploaded sheet into rows of text. The format is read from the content,
 * not the file name: Excel (.xlsx), OpenDocument (.ods), the HTML or XML files
 * that are often saved as .xls, and any delimited text.
 */
class SpreadsheetReader
{
    private const MAX_ROWS = 20000;

    private const MAX_COLUMNS = 100;

    private const MAX_UNZIPPED_BYTES = 60 * 1024 * 1024;

    /**
     * @return array<int, array<int, string>> the non-empty rows of the first sheet
     *
     * @throws ValidationException when the file is not a readable sheet
     */
    public function read(string $path): array
    {
        $content = (string) file_get_contents($path);

        $rows = match (true) {
            str_starts_with($content, "PK\x03\x04") => $this->readZipped($path),
            str_starts_with($content, "\xD0\xCF\x11\xE0") => $this->fail('This is an old Excel 97-2003 file. Open it, choose Save As "Excel Workbook (.xlsx)" or CSV, and upload that.'),
            str_starts_with($content, '%PDF') => $this->fail('A PDF is not a sheet. Download the Excel or CSV version from the courier.'),
            default => $this->readText($content),
        };

        $filled = [];

        foreach ($rows as $row) {
            $row = array_map(fn (string $cell): string => trim($cell), array_slice($row, 0, self::MAX_COLUMNS));

            if (implode('', $row) !== '') {
                $filled[] = $row;
            }

            if (count($filled) > self::MAX_ROWS) {
                $this->fail('The sheet has more than '.self::MAX_ROWS.' rows. Split it into smaller files.');
            }
        }

        return $filled;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readText(string $content): array
    {
        if (str_starts_with($content, "\xFF\xFE") || str_starts_with($content, "\xFE\xFF")) {
            $content = mb_convert_encoding(substr($content, 2), 'UTF-8', str_starts_with($content, "\xFF\xFE") ? 'UTF-16LE' : 'UTF-16BE');
        }

        if (str_contains($content, "\0")) {
            $this->fail('This file is not a sheet. Upload an Excel, ODS or CSV file.');
        }

        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $content = Str::chopStart($content, "\xEF\xBB\xBF");

        if (str_starts_with(ltrim($content), '<')) {
            return $this->readMarkup($content);
        }

        $sample = implode("\n", array_slice(preg_split('/\R/', $content, 30), 0, 20));
        $delimiter = collect([',', ';', "\t", '|'])->sortByDesc(fn (string $candidate): int => substr_count($sample, $candidate))->first();

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $rows = [];

        while (count($rows) <= self::MAX_ROWS + 1 && ($line = fgetcsv($stream, null, $delimiter, '"', '')) !== false) {
            $rows[] = array_map(fn (?string $cell): string => (string) $cell, $line);
        }

        fclose($stream);

        return $rows;
    }

    /**
     * An HTML table, or Excel's "XML Spreadsheet 2003".
     *
     * @return array<int, array<int, string>>
     */
    private function readMarkup(string $content): array
    {
        $isXml = str_contains($content, 'urn:schemas-microsoft-com:office:spreadsheet') && str_starts_with(ltrim($content), '<?xml');
        $document = $isXml ? $this->xml($content) : new DOMDocument;

        if (! $isXml) {
            libxml_use_internal_errors(true);
            $document->loadHTML('<?xml encoding="UTF-8">'.$content, LIBXML_NONET);
            libxml_clear_errors();
        }

        $rows = [];

        foreach ($document->getElementsByTagName($isXml ? 'Row' : 'tr') as $line) {
            $cells = [];

            foreach ($line->childNodes as $cell) {
                if ($cell instanceof DOMElement && in_array($cell->localName, ['td', 'th', 'Cell'], true)) {
                    $position = (int) $cell->getAttribute('ss:Index');

                    while ($position > count($cells) + 1 && count($cells) < self::MAX_COLUMNS) {
                        $cells[] = '';
                    }

                    $cells[] = $cell->textContent;
                }
            }

            $rows[] = $cells;
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readZipped(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            $this->fail('The file is damaged and could not be opened.');
        }

        $size = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $size += $zip->statIndex($index)['size'];
        }

        if ($size > self::MAX_UNZIPPED_BYTES) {
            $this->fail('The file is too large. Split it into smaller files.');
        }

        $rows = match (true) {
            $zip->locateName('xl/workbook.xml') !== false => $this->readXlsx($zip),
            $zip->locateName('content.xml') !== false => $this->readOds($zip),
            default => $this->fail('This zip file is not a sheet. Unzip it and upload the Excel or CSV inside.'),
        };

        $zip->close();

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readXlsx(ZipArchive $zip): array
    {
        $shared = [];

        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            foreach ($this->xml($xml)->getElementsByTagNameNS('*', 'si') as $item) {
                $shared[] = $this->richText($item);
            }
        }

        $sheet = $zip->getFromName($this->firstSheetPath($zip));

        if ($sheet === false) {
            $this->fail('No sheet was found in this Excel file.');
        }

        $rows = [];

        foreach ($this->xml($sheet)->getElementsByTagNameNS('*', 'row') as $line) {
            $cells = [];

            foreach ($line->getElementsByTagNameNS('*', 'c') as $cell) {
                $column = $this->columnIndex($cell->getAttribute('r')) ?? count($cells);

                if ($column >= self::MAX_COLUMNS) {
                    continue;
                }

                $value = $cell->getElementsByTagNameNS('*', 'v')->item(0)?->textContent ?? '';

                $cells[$column] = match ($cell->getAttribute('t')) {
                    's' => $shared[(int) $value] ?? '',
                    'inlineStr' => $this->richText($cell),
                    'str', 'e' => $value,
                    'b' => $value === '1' ? 'TRUE' : 'FALSE',
                    default => $this->plainNumber($value),
                };
            }

            if ($cells !== []) {
                $rows[] = array_map(fn (int $column): string => $cells[$column] ?? '', range(0, max(array_keys($cells))));
            }

            if (count($rows) > self::MAX_ROWS + 1) {
                break;
            }
        }

        return $rows;
    }

    private function firstSheetPath(ZipArchive $zip): string
    {
        $first = $this->xml((string) $zip->getFromName('xl/workbook.xml'))->getElementsByTagNameNS('*', 'sheet')->item(0);
        $relations = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($first !== null && $relations !== false) {
            $id = $first->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');

            foreach ($this->xml($relations)->getElementsByTagNameNS('*', 'Relationship') as $relation) {
                if ($relation->getAttribute('Id') === $id) {
                    $target = $relation->getAttribute('Target');

                    return str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/'.$target;
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readOds(ZipArchive $zip): array
    {
        $table = $this->xml((string) $zip->getFromName('content.xml'))->getElementsByTagNameNS('*', 'table')->item(0);
        $rows = [];

        foreach ($table?->getElementsByTagNameNS('*', 'table-row') ?? [] as $line) {
            $cells = [];

            foreach ($line->childNodes as $cell) {
                if (! $cell instanceof DOMElement) {
                    continue;
                }

                $text = [];

                foreach ($cell->getElementsByTagNameNS('*', 'p') as $paragraph) {
                    $text[] = $paragraph->textContent;
                }

                /* Empty cells are stored once with a huge repeat count, hence the cap. */
                $repeat = max(1, (int) $cell->getAttribute('table:number-columns-repeated'));

                for ($copy = 0; $copy < $repeat && count($cells) < self::MAX_COLUMNS; $copy++) {
                    $cells[] = implode(' ', $text);
                }
            }

            $rows[] = $cells;

            if (count($rows) > self::MAX_ROWS + 1) {
                break;
            }
        }

        return $rows;
    }

    private function xml(string $xml): DOMDocument
    {
        $document = new DOMDocument;

        libxml_use_internal_errors(true);
        $loaded = $xml !== '' && $document->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();

        if (! $loaded) {
            $this->fail('The file is damaged and could not be read.');
        }

        return $document;
    }

    /**
     * The text of a shared or inline string, without phonetic hints.
     */
    private function richText(DOMElement $element): string
    {
        $text = '';

        foreach ($element->getElementsByTagNameNS('*', 't') as $part) {
            if ($part->parentNode->localName !== 'rPh') {
                $text .= $part->textContent;
            }
        }

        return $text;
    }

    /**
     * Long tracking numbers are stored as 1.2345E+14; write them out in full.
     */
    private function plainNumber(string $value): string
    {
        return preg_match('/^-?\d+(\.\d+)?E\+?\d+$/i', $value) ? sprintf('%.0f', (float) $value) : $value;
    }

    /**
     * "C7" is column 2.
     */
    private function columnIndex(string $reference): ?int
    {
        if (! preg_match('/^([A-Z]{1,3})/', $reference, $match)) {
            return null;
        }

        $index = 0;

        foreach (str_split($match[1]) as $letter) {
            $index = $index * 26 + ord($letter) - 64;
        }

        return $index - 1;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['sheet' => $message]);
    }
}
