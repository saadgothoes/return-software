<x-layouts.app title="Products">
    <x-page-header title="Products">
        <x-slot:actions>
            <x-button :href="route('products.create')" class="px-4 py-2.5">Add Product</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('products.index') }}" class="mb-4 flex gap-2">
        <label for="q" class="sr-only">Search products</label>
        <input id="q" type="search" name="q" value="{{ $search }}" placeholder="Search by name or SKU"
               class="block w-full min-w-0 rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-slate-900 shadow-sm placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-brand-500">
        <x-button variant="secondary" class="px-4"><x-icon name="search" /><span class="sr-only">Search</span></x-button>
    </form>

    <x-card :padded="false">
        @if ($products->isEmpty())
            <p class="px-4 py-10 text-center text-sm text-slate-500">
                {{ $search ? 'No products match your search.' : 'No products yet. Add your first product to get started.' }}
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-2 font-medium">Product</th>
                            <th class="px-4 py-2 text-right font-medium">Weight</th>
                            <th class="hidden px-4 py-2 text-right font-medium md:table-cell">Cost</th>
                            <th class="hidden px-4 py-2 text-right font-medium md:table-cell">Sale</th>
                            <th class="px-4 py-2 text-right font-medium">Stock</th>
                            <th class="px-4 py-2"><span class="sr-only">Edit</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 tabular-nums">
                        @foreach ($products as $product)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-medium">{{ $product->name }}</p>
                                    @if ($product->sku)
                                        <p class="text-xs text-slate-500">{{ $product->sku }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">{{ number_format($product->weight_grams) }} g</td>
                                <td class="hidden px-4 py-3 text-right md:table-cell">{{ $product->cost_price !== null ? 'Rs '.number_format($product->cost_price, 2) : '—' }}</td>
                                <td class="hidden px-4 py-3 text-right md:table-cell">{{ $product->sale_price !== null ? 'Rs '.number_format($product->sale_price, 2) : '—' }}</td>
                                <td @class(['px-4 py-3 text-right font-semibold', 'text-red-700' => $product->isLowOnStock()])>{{ $product->stock }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('products.edit', $product) }}" class="inline-flex items-center gap-1 font-medium text-brand-700"><x-icon name="edit" class="size-4" /> Edit</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    <div class="mt-4">{{ $products->links() }}</div>
</x-layouts.app>
