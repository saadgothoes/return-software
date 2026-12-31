<?php

namespace App\Http\Controllers;

use App\Enums\Platform;
use App\Http\Requests\CompareReturnsRequest;
use App\Services\CsvExport;
use App\Services\ReturnSheetComparer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Results are kept in the cache for a day, so they can be reopened and downloaded.
 */
class ReturnComparisonController extends Controller
{
    public function create(): View
    {
        return view('compare.create', ['platforms' => Platform::cases()]);
    }

    public function store(CompareReturnsRequest $request, ReturnSheetComparer $comparer): RedirectResponse
    {
        $result = $comparer->compare($request->file('sheet')->getRealPath(), $request->validated('id_column'));
        $key = (string) Str::uuid();

        Cache::put($this->cacheKey($key), [
            ...$result,
            'platform' => $request->validated('platform'),
            'file' => $request->file('sheet')->getClientOriginalName(),
        ], now()->addDay());

        return redirect()->route('compare.show', $key);
    }

    public function show(string $comparison): View
    {
        $result = $this->find($comparison);

        return view('compare.show', [
            'key' => $comparison,
            'result' => $result,
            'platform' => Platform::from($result['platform']),
        ]);
    }

    /**
     * Download the sheet rows that were never scanned as returned.
     */
    public function export(string $comparison, CsvExport $csv): StreamedResponse
    {
        $result = $this->find($comparison);

        return $csv->download("not-returned-{$result['platform']}", $result['headings'], $result['missing']);
    }

    /**
     * @return array{id_column: string, headings: array<int, string>, total: int, matched: int, missing: array<int, array<int, string>>, platform: string, file: string}
     */
    private function find(string $comparison): array
    {
        return Cache::get($this->cacheKey($comparison)) ?? abort(404, 'This comparison has expired. Upload the sheet again.');
    }

    private function cacheKey(string $comparison): string
    {
        return 'comparison:'.Auth::id().":{$comparison}";
    }
}
