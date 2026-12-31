<x-layouts.app title="Products">
    <x-page-header title="Products" icon="products" :subtitle="$products->total().' '.\Illuminate\Support\Str::plural('product', $products->total())">
        <x-slot:actions>
            <x-export-button :href="route('products.export', request()->query())" />
            <x-button variant="light" :href="route('products.create')" class="px-4 py-2.5 text-sm"><x-icon name="plus" class="size-4" /> Add Product</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card :padded="false">
        <form method="GET" action="{{ route('products.index') }}" class="flex gap-2 p-4">
            <label for="q" class="sr-only">Search products</label>
            <div class="relative grow">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
                <input id="q" type="search" name="q" value="{{ $search }}" placeholder="Search by name or SKU"
                       class="block w-full min-w-0 rounded-2xl border border-slate-200 bg-slate-50/70 py-3 pr-4 pl-12 text-slate-900 transition placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
            </div>
            <x-button variant="secondary" class="px-4"><x-icon name="search" /><span class="sr-only">Search</span></x-button>
        </form>

        @if ($products->isEmpty())
            <div class="flex flex-col items-center gap-2 px-5 pt-4 pb-10 text-center">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><x-icon name="products" class="size-6" /></span>
                <p class="text-sm text-slate-500">{{ $search ? 'No products match your search.' : 'No products yet. Add your first product to get started.' }}</p>
            </div>
        @else
            <ul class="divide-y divide-slate-100 border-t border-slate-100">
                @foreach ($products as $product)
                    @php($low = $product->isLowOnStock())
                    <li class="flex items-center gap-3 px-5 py-4 transition hover:bg-slate-50/70">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-linear-to-br from-indigo-500 to-fuchsia-500 font-bold text-white shadow-md shadow-indigo-500/20">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</span>
                        <div class="min-w-0 grow">
                            <a href="{{ route('products.show', $product) }}" class="block truncate font-semibold text-indigo-700 hover:underline">{{ $product->name }}</a>
                            <p class="mt-0.5 flex flex-wrap gap-x-2 text-xs text-slate-500">
                                @if ($product->sku)<span>{{ $product->sku }}</span>@endif
                                <span>{{ number_format($product->weight_grams) }} g</span>
                                @if ($product->sale_price !== null)<span class="hidden sm:inline">Rs {{ number_format($product->sale_price, 2) }}</span>@endif
                            </p>
                        </div>
                        <span @class([
                            'shrink-0 rounded-xl px-3 py-1.5 text-sm font-extrabold tabular-nums',
                            'bg-rose-100 text-rose-700' => $low,
                            'bg-emerald-100 text-emerald-700' => ! $low,
                        ])>{{ $product->stock }}</span>
                        <a href="{{ route('products.edit', $product) }}" class="inline-flex shrink-0 items-center gap-1 rounded-xl bg-indigo-50 px-3 py-1.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">
                            <x-icon name="edit" class="size-4" /> Edit
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    <div class="mt-4">{{ $products->links() }}</div>
</x-layouts.app>
