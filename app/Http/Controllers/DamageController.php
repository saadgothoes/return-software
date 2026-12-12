<?php

namespace App\Http\Controllers;

use App\Enums\Platform;
use App\Http\Requests\DateRangeRequest;
use App\Models\Scan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class DamageController extends Controller
{
    public function index(DateRangeRequest $request): View
    {
        $damages = Scan::query()
            ->returns()
            ->damaged()
            ->with('product')
            ->scannedBetween($request->from(), $request->to())
            ->when($request->platform(), fn (Builder $query, Platform $platform) => $query->where('platform', $platform))
            ->latest('scanned_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('damages.index', ['damages' => $damages, 'platforms' => Platform::cases()]);
    }
}
