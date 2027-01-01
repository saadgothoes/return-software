<?php

namespace App\Http\Controllers;

use App\Http\Requests\CorrectStockRequest;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;

class StockCorrectionController extends Controller
{
    public function __invoke(CorrectStockRequest $request, Product $product, InventoryService $inventory): RedirectResponse
    {
        $stock = $request->integer('correct_stock');

        $inventory->correctStock($product, $stock, $request->integer('seen'));

        return redirect()
            ->route('products.show', $product)
            ->with('success', "{$product->name} stock is now {$stock}.");
    }
}
