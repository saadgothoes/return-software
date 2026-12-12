<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddStockRequest;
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
}
