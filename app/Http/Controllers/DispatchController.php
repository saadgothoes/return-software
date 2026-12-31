<?php

namespace App\Http\Controllers;

use App\Enums\Platform;
use App\Http\Requests\DispatchRequest;
use App\Models\Product;
use App\Services\DashboardReport;
use App\Services\InventoryService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DispatchController extends Controller
{
    public function create(Request $request, DashboardReport $report): View
    {
        $today = CarbonImmutable::today();

        return view('dispatch.create', [
            'products' => Product::query()->orderBy('name')->get(),
            'platforms' => Platform::cases(),
            'defaults' => $request->filled('product')
                ? ['product_id' => $request->integer('product')]
                : $request->session()->get('dispatch_defaults', []),
            'todayByPlatform' => $report->byPlatform($today->startOfDay(), $today->endOfDay()),
        ]);
    }

    public function store(DispatchRequest $request, InventoryService $inventory): RedirectResponse
    {
        $product = Product::findOrFail($request->integer('product_id'));
        $platform = $request->enum('platform', Platform::class);
        $quantity = $request->integer('quantity');

        $inventory->dispatch($product, $platform, $quantity);

        $request->session()->put('dispatch_defaults', ['product_id' => $product->id]);

        $stockLeft = $product->fresh()->stock;
        $parcels = Str::plural('parcel', $quantity);

        return redirect()
            ->route('dispatch.create')
            ->with('success', "Dispatched {$quantity} {$parcels} of {$product->name} on {$platform->label()}. Stock left: {$stockLeft}.");
    }
}
