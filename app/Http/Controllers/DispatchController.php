<?php

namespace App\Http\Controllers;

use App\Enums\Platform;
use App\Http\Requests\DispatchRequest;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DispatchController extends Controller
{
    /**
     * Without a `qr` the page offers the scanner; with one it shows the dispatch form,
     * or the reason the QR cannot be dispatched.
     */
    public function create(Request $request, InventoryService $inventory): View
    {
        $qr = $request->string('qr')->trim()->toString() ?: null;

        return view('dispatch.create', [
            'qr' => $qr,
            'existing' => $qr ? $inventory->dispatchFor($qr) : null,
            'products' => Product::query()->orderBy('name')->get(),
            'platforms' => Platform::cases(),
            'defaults' => $request->session()->get('dispatch_defaults', []),
        ]);
    }

    public function store(DispatchRequest $request, InventoryService $inventory): RedirectResponse
    {
        $product = Product::findOrFail($request->integer('product_id'));
        $platform = $request->enum('platform', Platform::class);

        $scan = $inventory->dispatch($request->validated('qr_id'), $product, $platform);

        $request->session()->put('dispatch_defaults', [
            'product_id' => $product->id,
            'platform' => $platform->value,
        ]);

        $stockLeft = $product->fresh()->stock;

        return redirect()
            ->route('dispatch.create')
            ->with('success', "Dispatched {$scan->qr_id}: {$product->name} on {$platform->label()}. Stock left: {$stockLeft}.")
            ->with('scan_next', true);
    }
}
