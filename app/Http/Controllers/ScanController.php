<?php

namespace App\Http\Controllers;

use App\Enums\Platform;
use App\Enums\ScanType;
use App\Http\Requests\ScanIndexRequest;
use App\Models\Scan;
use App\Services\CsvExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScanController extends Controller
{
    public function index(ScanIndexRequest $request): View
    {
        $scans = $this->filtered($request)->with('product')->paginate(25)->withQueryString();

        return view('scans.index', ['scans' => $scans, 'platforms' => Platform::cases()]);
    }

    /**
     * Download every scan that matches the current filters.
     */
    public function export(ScanIndexRequest $request, CsvExport $csv): StreamedResponse
    {
        $rows = $this->filtered($request)->with('product')->lazy(500)->map(fn (Scan $scan): array => [
            $scan->scanned_at->format('Y-m-d'),
            $scan->scanned_at->format('H:i'),
            $scan->type === ScanType::Dispatch ? 'Dispatch' : 'Return',
            $scan->return_condition?->label() ?? '',
            $scan->qr_id,
            $scan->product->name,
            $scan->product->sku,
            $scan->platform->label(),
            $scan->note,
            $scan->quantity,
        ]);

        return $csv->download('scans', ['Date', 'Time', 'Type', 'Condition', 'QR ID', 'Product', 'SKU', 'Platform', 'Note', 'Quantity'], $rows);
    }

    /**
     * @return Builder<Scan>
     */
    private function filtered(ScanIndexRequest $request): Builder
    {
        $qr = $request->string('qr')->trim()->toString();

        return Scan::query()
            ->scannedBetween($request->from(), $request->to())
            ->when($qr !== '', fn (Builder $query) => $query->matchingQr($qr))
            ->when($request->platform(), fn (Builder $query, Platform $platform) => $query->where('platform', $platform))
            ->when($request->input('type'), fn (Builder $query, string $type) => match ($type) {
                'dispatch' => $query->dispatches(),
                'return' => $query->returns(),
                'damaged' => $query->returns()->damaged(),
            })
            ->latest('scanned_at')
            ->latest('id');
    }
}
