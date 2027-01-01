<x-layouts.app :title="$product->name">
    <x-page-header :title="$product->name" icon="products" :subtitle="$product->sku">
        <x-slot:actions>
            <x-button variant="light" :href="route('products.edit', $product)" class="px-4 py-2.5 text-sm"><x-icon name="edit" class="size-4" /> Edit</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <x-stat label="Current stock" :value="$product->stock" icon="layers" :tone="$product->isLowOnStock() ? 'red' : 'green'" />
        <x-stat label="Total dispatched" :value="$couriers->sum('dispatched')" icon="dispatch" tone="blue" />
        <x-stat label="Total returned" :value="$couriers->sum('returned')" icon="return" tone="indigo" />
        <x-stat label="Damaged" :value="$couriers->sum('damaged')" icon="damage" tone="amber" />
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3">
        <x-button :href="route('dispatch.create', ['product' => $product->id])" class="py-4"><x-icon name="dispatch" /> Dispatch</x-button>
        <x-button variant="success" :href="route('stock.create', ['product' => $product->id])" class="py-4"><x-icon name="plus" /> Add stock</x-button>
    </div>

    <x-card title="By courier" icon="pie" tone="violet" class="mb-5" :padded="false">
        <ul class="divide-y divide-slate-100">
            @foreach ($couriers as $row)
                <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5">
                    <x-platform-badge :platform="$row['platform']" />
                    <p class="text-sm text-slate-600">
                        Dispatched <strong>{{ $row['dispatched'] }}</strong> · Returned <strong>{{ $row['returned'] }}</strong> · Damaged <strong>{{ $row['damaged'] }}</strong>
                    </p>
                </li>
            @endforeach
        </ul>
    </x-card>

    <x-card title="Details" icon="products" class="mb-5">
        <dl class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
            @foreach ([
                'Weight' => number_format($product->weight_grams).' g',
                'Cost price' => $product->cost_price === null ? '-' : 'Rs '.number_format($product->cost_price, 2),
                'Sale price' => $product->sale_price === null ? '-' : 'Rs '.number_format($product->sale_price, 2),
                'Stock added so far' => $added,
                'Notes' => $product->notes ?: '-',
            ] as $label => $value)
                <div>
                    <dt class="text-xs font-semibold text-slate-500">{{ $label }}</dt>
                    <dd class="mt-0.5 font-semibold break-words text-slate-900">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </x-card>

    <x-card title="Stock added (tap Edit to fix a mistake)" icon="stock" tone="green" class="mb-5" :padded="false">
        <x-stock-history :additions="$additions" empty="No stock added yet." />
    </x-card>

    <x-card title="Latest activity" icon="history" tone="blue" :padded="false">
        <x-scan-list :scans="$recentScans" empty="Nothing dispatched or returned yet." />
    </x-card>
</x-layouts.app>
