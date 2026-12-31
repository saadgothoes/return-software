<?php

namespace App\Http\Controllers;

use App\Enums\Platform;
use App\Http\Requests\DateRangeRequest;
use App\Models\Scan;
use App\Services\CsvExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DamageController extends Controller
{
    public function index(DateRangeRequest $request): View
    {
        $damages = $this->filtered($request)->with('product')->paginate(20)->withQueryString();

        return view('damages.index', ['damages' => $damages, 'platforms' => Platform::cases()]);
    }

    /**
     * Download every damaged return that matches the current filters.
     */
    public function export(DateRangeRequest $request, CsvExport $csv): StreamedResponse
    {
        $rows = $this->filtered($request)->with('product')->lazy(500)->map(fn (Scan $damage): array => [
            $damage->scanned_at->format('Y-m-d'),
            $damage->scanned_at->format('H:i'),
            $damage->qr_id,
            $damage->product->name,
            $damage->product->sku,
            $damage->platform->label(),
            $damage->note,
        ]);

        return $csv->download('damage-list', ['Date', 'Time', 'QR ID', 'Product', 'SKU', 'Platform', 'Note'], $rows);
    }

    /**
     * @return Builder<Scan>
     */
    private function filtered(DateRangeRequest $request): Builder
    {
        return Scan::query()
            ->returns()
            ->damaged()
            ->scannedBetween($request->from(), $request->to())
            ->when($request->platform(), fn (Builder $query, Platform $platform) => $query->where('platform', $platform))
            ->latest('scanned_at')
            ->latest('id');
    }
}
