<?php

namespace App\Http\Controllers;

use App\Enums\Platform;
use App\Http\Requests\ScanIndexRequest;
use App\Models\Scan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class ScanController extends Controller
{
    public function index(ScanIndexRequest $request): View
    {
        $qr = $request->string('qr')->trim()->toString();

        $scans = Scan::query()
            ->with('product')
            ->scannedBetween($request->from(), $request->to())
            ->when($qr !== '', fn (Builder $query) => $query->matchingQr($qr))
            ->when($request->platform(), fn (Builder $query, Platform $platform) => $query->where('platform', $platform))
            ->when($request->input('type'), fn (Builder $query, string $type) => match ($type) {
                'dispatch' => $query->dispatches(),
                'return' => $query->returns(),
                'damaged' => $query->returns()->damaged(),
            })
            ->latest('scanned_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('scans.index', ['scans' => $scans, 'platforms' => Platform::cases()]);
    }
}
