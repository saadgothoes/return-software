<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddStockRequest;
use App\Http\Requests\UpdateStockRequest;
use App\Models\Product;
use App\Models\StockAddition;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StockAdditionController extends Controller
{
    public function create(): View
    {
        return view('stock.create', [
            'products' => Product::query()->orderBy('name')->get(),
            'recent' => StockAddition::query()->with('product')->latest()->latest('id')->limit(10)->get(),
        ]);
    }

    public function store(AddStockRequest $request, InventoryService $inventory): RedirectResponse
    {
        $product = Product::findOrFail($request->integer('product_id'));
        $quantity = $request->integer('quantity');

        $inventory->addStock($product, $quantity, $request->validated('note'));

        return redirect()
            ->route('stock.create')
            ->with('success', "Added {$quantity} to {$product->name}. Stock is now {$product->stock}.");
    }

    public function edit(StockAddition $stockAddition): View
    {
        abort_if($stockAddition->isRemoval(), 404);

        return view('stock.edit', ['addition' => $stockAddition->load('product')]);
    }

    public function update(UpdateStockRequest $request, StockAddition $stockAddition, InventoryService $inventory): RedirectResponse
    {
        abort_if($stockAddition->isRemoval(), 404);

        $inventory->updateAddition($stockAddition, $request->integer('quantity'), $request->validated('note'));

        $product = $stockAddition->product()->firstOrFail();

        return redirect()
            ->route('products.show', $product)
            ->with('success', "Stock entry corrected. {$product->name} stock is now {$product->stock}.");
    }

    public function destroy(StockAddition $stockAddition, InventoryService $inventory): RedirectResponse
    {
        $inventory->removeAddition($stockAddition);

        $product = $stockAddition->product()->firstOrFail();

        return redirect()
            ->route('products.show', $product)
            ->with('success', "Stock entry deleted. {$product->name} stock is now {$product->stock}.");
    }
}
