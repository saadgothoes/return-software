<x-layouts.app :title="$product->name">
    <x-page-header :title="$product->name" icon="products" :subtitle="$product->sku">
        <x-slot:actions>
            <x-button variant="light" :href="route('products.edit', $product)" class="px-4 py-2.5 text-sm"><x-icon name="edit" class="size-4" /> Edit</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card id="correct-stock" class="mb-5 scroll-mt-20">
        <div class="grid gap-5 md:grid-cols-2 md:items-center md:gap-8">
            <div>
                <p class="text-sm font-semibold text-slate-500">Current stock</p>
                <p class="mt-1 flex items-center gap-3">
                    <span class="text-5xl font-extrabold tracking-tight tabular-nums text-slate-900">{{ number_format($product->stock) }}</span>
                    @if ($product->stock < 1)
                        <x-badge tone="red">Out of stock</x-badge>
                    @elseif ($product->isLowOnStock())
                        <x-badge tone="amber">Low stock</x-badge>
                    @else
                        <x-badge tone="green">In stock</x-badge>
                    @endif
                </p>
                <div class="mt-4 grid grid-cols-2 gap-2.5">
                    <x-button :href="route('dispatch.create', ['product' => $product->id])" class="px-3"><x-icon name="dispatch" class="size-4" /> Dispatch</x-button>
                    <x-button variant="success" :href="route('stock.create', ['product' => $product->id])" class="px-3"><x-icon name="plus" class="size-4" /> Add stock</x-button>
                </div>
            </div>

            <form method="POST" action="{{ route('products.stock', $product) }}" class="rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200">
                @csrf
                @method('PUT')
                <input type="hidden" name="seen" value="{{ $product->stock }}">
                <x-field label="Wrong stock? Type the correct number" name="correct_stock">
                    <div class="flex gap-2">
                        <button type="button" data-step="correct_stock" data-by="-1" aria-label="One less" class="size-12 shrink-0 cursor-pointer rounded-2xl bg-white text-2xl font-bold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-100 active:scale-95">−</button>
                        <x-input name="correct_stock" type="number" inputmode="numeric" min="0" max="1000000" step="1" :value="old('correct_stock', $product->stock)" required class="min-w-0 text-center text-xl font-extrabold tabular-nums" />
                        <button type="button" data-step="correct_stock" data-by="1" aria-label="One more" class="size-12 shrink-0 cursor-pointer rounded-2xl bg-white text-2xl font-bold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-100 active:scale-95">+</button>
                    </div>
                </x-field>
                <p class="mt-2 min-h-5 text-sm font-semibold text-slate-600" data-difference="correct_stock" data-from="{{ $product->stock }}" role="status"></p>
                <x-button variant="secondary" class="mt-1 w-full">Save correct stock</x-button>
            </form>
        </div>
    </x-card>

    <div class="mb-5 grid grid-cols-3 gap-3">
        <x-stat label="Dispatched" :value="number_format($couriers->sum('dispatched'))" icon="dispatch" tone="blue" />
        <x-stat label="Returned" :value="number_format($couriers->sum('returned'))" icon="return" tone="green" />
        <x-stat label="Damaged" :value="number_format($couriers->sum('damaged'))" icon="damage" tone="red" />
    </div>

    <div class="mb-5 grid gap-5 md:grid-cols-2">
        <x-card title="By courier" icon="pie" tone="violet">
            <table class="w-full text-sm">
                <thead class="text-xs text-slate-500">
                    <tr>
                        <th scope="col" class="pb-2 text-left font-semibold">Courier</th>
                        <th scope="col" class="pb-2 text-right font-semibold">Dispatch</th>
                        <th scope="col" class="pb-2 text-right font-semibold">Return</th>
                        <th scope="col" class="pb-2 text-right font-semibold">Damaged</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 border-t border-slate-100 font-bold tabular-nums">
                    @foreach ($couriers as $row)
                        <tr>
                            <th scope="row" class="py-3 text-left"><x-platform-badge :platform="$row['platform']" /></th>
                            <td class="text-right">{{ number_format($row['dispatched']) }}</td>
                            <td class="text-right">{{ number_format($row['returned']) }}</td>
                            <td class="text-right">{{ number_format($row['damaged']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>

        <x-card title="Details" icon="products">
            <dl class="divide-y divide-slate-100 text-sm">
                @foreach (array_filter([
                    'Weight' => number_format($product->weight_grams).' g',
                    'Cost price' => $product->cost_price === null ? null : 'Rs '.number_format($product->cost_price, 2),
                    'Sale price' => $product->sale_price === null ? null : 'Rs '.number_format($product->sale_price, 2),
                    'Total stock added' => number_format($added),
                    'Notes' => $product->notes,
                ], filled(...)) as $label => $value)
                    <div class="flex justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                        <dt class="shrink-0 text-slate-500">{{ $label }}</dt>
                        <dd class="min-w-0 text-right font-semibold break-words text-slate-900">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-card>
    </div>

    <x-card title="Stock history" icon="stock" tone="green" class="mb-5" :padded="false">
        <x-stock-history :additions="$additions" empty="No stock added yet." />
    </x-card>

    <x-card title="Latest activity" icon="history" tone="blue" :padded="false">
        <x-scan-list :scans="$recentScans" empty="Nothing dispatched or returned yet." />
    </x-card>
</x-layouts.app>
