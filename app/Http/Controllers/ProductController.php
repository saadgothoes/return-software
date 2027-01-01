<?php

namespace App\Http\Controllers;

use App\Enums\Platform;
use App\Enums\ReturnCondition;
use App\Enums\ScanType;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Services\CsvExport;
use App\Services\InventoryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        $products = $this->filtered($search)->paginate(30)->withQueryString();

        return view('products.index', ['products' => $products, 'search' => $search]);
    }

    /**
     * Download the product list with current stock, matching the search.
     */
    public function export(Request $request, CsvExport $csv): StreamedResponse
    {
        $rows = $this->filtered($request->string('q')->trim()->toString())->lazy(500)->map(fn (Product $product): array => [
            $product->name,
            $product->sku,
            $product->weight_grams,
            $product->cost_price,
            $product->sale_price,
            $product->stock,
            $product->low_stock_level,
            $product->isLowOnStock() ? 'Yes' : 'No',
            $product->notes,
        ]);

        return $csv->download('products-stock', ['Product', 'SKU', 'Weight (g)', 'Cost price', 'Sale price', 'Stock', 'Low stock level', 'Low stock', 'Notes'], $rows);
    }

    /**
     * @return Builder<Product>
     */
    private function filtered(string $search): Builder
    {
        return Product::query()
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query->whereLike('name', "%{$search}%")->orWhereLike('sku', "%{$search}%"),
            ))
            ->orderBy('name')
            ->orderBy('id');
    }

    /**
     * One product: its stock, movement per courier and latest entries.
     */
    public function show(Product $product): View
    {
        $totals = $product->scans()
            ->toBase()
            ->selectRaw('platform, type, return_condition, sum(quantity) as total')
            ->groupBy('platform', 'type', 'return_condition')
            ->get();

        $couriers = collect(Platform::cases())->map(fn (Platform $platform): array => [
            'platform' => $platform,
            'dispatched' => (int) $totals->where('platform', $platform->value)->where('type', ScanType::Dispatch->value)->sum('total'),
            'returned' => (int) $totals->where('platform', $platform->value)->where('type', ScanType::Return->value)->sum('total'),
            'damaged' => (int) $totals->where('platform', $platform->value)->where('return_condition', ReturnCondition::Damaged->value)->sum('total'),
        ]);

        return view('products.show', [
            'product' => $product,
            'couriers' => $couriers,
            'added' => (int) $product->stockAdditions()->sum('quantity'),
            'additions' => $product->stockAdditions()->with('product')->latest()->latest('id')->limit(50)->get(),
            'recentScans' => $product->scans()->with('product')->latest('scanned_at')->latest('id')->limit(20)->get(),
        ]);
    }

    public function create(): View
    {
        return view('products.create', ['product' => new Product]);
    }

    public function store(ProductRequest $request, InventoryService $inventory): RedirectResponse
    {
        $product = DB::transaction(function () use ($request, $inventory): Product {
            $product = Product::create($request->safe()->except('stock'));

            if ($request->integer('stock') > 0) {
                $inventory->addStock($product, $request->integer('stock'), 'First stock');
            }

            return $product;
        });

        return redirect()
            ->route('products.index')
            ->with('success', "{$product->name} was added with {$request->integer('stock')} in stock.");
    }

    public function edit(Product $product): View
    {
        return view('products.edit', ['product' => $product]);
    }

    public function update(ProductRequest $request, Product $product, InventoryService $inventory): RedirectResponse
    {
        DB::transaction(function () use ($request, $product, $inventory): void {
            $product->update($request->safe()->except('add_stock'));

            if ($request->filled('add_stock')) {
                $inventory->addStock($product, $request->integer('add_stock'));
            }
        });

        return redirect()
            ->route('products.index')
            ->with('success', "{$product->name} was updated. Stock is {$product->stock}.");
    }
}
