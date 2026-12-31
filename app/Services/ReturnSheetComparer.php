<?php

namespace App\Services;

use App\Models\Scan;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Checks a courier's sheet of returned parcels against the returns we scanned.
 */
class ReturnSheetComparer
{
    /**
     * Header words that usually mark the parcel id, most specific first.
     */
    private const ID_HEADERS = ['tracking', 'consignment', 'cn', 'awb', 'barcode', 'qr', 'parcel id', 'order id', 'order', 'id'];

    public function __construct(private SpreadsheetReader $reader) {}

    /**
     * @return array{id_column: string, headings: array<int, string>, total: int, matched: int, missing: array<int, array<int, string>>}
     *
     * @throws ValidationException when the file cannot be read, has no rows or lacks the named column
     */
    public function compare(string $path, ?string $idColumn = null): array
    {
        [$headings, $rows] = $this->read($path);

        $returned = Scan::query()->returns()->toBase()->pluck('qr_id')
            ->mapWithKeys(fn (string $id): array => [$this->normalise($id) => true])
            ->all();

        $index = $idColumn === null
            ? $this->guessIdColumn($headings, $rows, $returned)
            : $this->findColumn($headings, $idColumn);

        $parcels = $rows
            ->filter(fn (array $row): bool => $this->normalise($row[$index]) !== '')
            ->unique(fn (array $row): string => $this->normalise($row[$index]));

        if ($parcels->isEmpty()) {
            throw ValidationException::withMessages(['sheet' => "No ids were found in the \"{$headings[$index]}\" column."]);
        }

        $missing = $parcels->reject(fn (array $row): bool => isset($returned[$this->normalise($row[$index])]));

        return [
            'id_column' => $headings[$index],
            'headings' => $headings,
            'total' => $parcels->count(),
            'matched' => $parcels->count() - $missing->count(),
            'missing' => $missing->values()->all(),
        ];
    }

    /**
     * Courier exports often put a title above the table, so the headings are the
     * first row that is at least half as wide as the widest one.
     *
     * @return array{0: array<int, string>, 1: Collection<int, array<int, string>>}
     */
    private function read(string $path): array
    {
        $lines = $this->reader->read($path);
        $filled = fn (array $line): int => count(array_filter($line, fn (string $cell): bool => $cell !== ''));
        $widest = $lines === [] ? 0 : max(array_map($filled, $lines));

        while ($lines !== [] && $filled($lines[0]) < min($widest, max(2, $widest / 2))) {
            array_shift($lines);
        }

        if (count($lines) < 2) {
            throw ValidationException::withMessages(['sheet' => 'The sheet needs a heading row and at least one parcel row.']);
        }

        $width = max(array_map('count', $lines));
        $headings = array_pad(array_shift($lines), $width, '');
        $headings = array_map(fn (string $heading, int $index): string => $heading !== '' ? $heading : 'Column '.($index + 1), $headings, array_keys($headings));

        return [$headings, collect($lines)->map(fn (array $line): array => array_pad($line, $width, ''))];
    }

    /**
     * The column holding the most ids we already know wins; otherwise go by its heading.
     *
     * @param  array<int, string>  $headings
     * @param  Collection<int, array<int, string>>  $rows
     * @param  array<string, bool>  $returned
     */
    private function guessIdColumn(array $headings, Collection $rows, array $returned): int
    {
        $matches = collect(array_keys($headings))
            ->mapWithKeys(fn (int $index): array => [
                $index => $rows->filter(fn (array $row): bool => isset($returned[$this->normalise($row[$index])]))->count(),
            ])
            ->sortDesc();

        if ($matches->first() > 0) {
            return $matches->keys()->first();
        }

        foreach (self::ID_HEADERS as $word) {
            foreach ($headings as $index => $heading) {
                if (preg_match('/\b'.$word.'\b/', str_replace(['_', '-'], ' ', mb_strtolower($heading)))) {
                    return $index;
                }
            }
        }

        /* No known heading: take the column whose values look most like parcel ids. */
        return collect(array_keys($headings))
            ->sortByDesc(fn (int $index): int => $rows->pluck($index)
                ->filter(fn (string $value): bool => preg_match('/^(?=.*\d)[A-Za-z0-9\-_\/]{5,}$/', $value) === 1)
                ->unique()
                ->count())
            ->first();
    }

    /**
     * @param  array<int, string>  $headings
     */
    private function findColumn(array $headings, string $name): int
    {
        foreach ($headings as $index => $heading) {
            if (strcasecmp($heading, trim($name)) === 0) {
                return $index;
            }
        }

        throw ValidationException::withMessages([
            'id_column' => 'There is no column with that heading. Columns: '.implode(', ', $headings),
        ]);
    }

    private function normalise(string $id): string
    {
        return mb_strtoupper(trim($id));
    }
}
