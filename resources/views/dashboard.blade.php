<x-layouts.app title="Dashboard">
    <x-page-header title="Dashboard" :subtitle="now()->format('l, d M Y')" />

    <x-card class="mb-4">
        <form method="GET" action="{{ route('scans.index') }}" class="flex gap-2">
            <label for="qr-search" class="sr-only">Search by QR ID</label>
            <input id="qr-search" type="search" name="qr" placeholder="Search by QR ID" autocomplete="off" required
                   class="block w-full min-w-0 rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-slate-900 shadow-sm placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-brand-500">
            <x-button class="px-4"><x-icon name="search" /><span class="hidden sm:inline">Search</span></x-button>
        </form>
    </x-card>

    <div class="mb-4 grid grid-cols-3 gap-3">
        <x-card class="!p-0"><div class="p-3 sm:p-4"><p class="text-xs font-medium text-slate-500">Products</p><p class="mt-1 text-2xl font-semibold tabular-nums">{{ $productCount }}</p></div></x-card>
        <x-card class="!p-0"><div class="p-3 sm:p-4"><p class="text-xs font-medium text-slate-500">Units in stock</p><p class="mt-1 text-2xl font-semibold tabular-nums">{{ number_format($unitsInStock) }}</p></div></x-card>
        <x-card class="!p-0"><div class="p-3 sm:p-4"><p class="text-xs font-medium text-slate-500">Low stock</p><p @class(['mt-1 text-2xl font-semibold tabular-nums', 'text-red-700' => $lowStock->isNotEmpty()])>{{ $lowStock->count() }}</p></div></x-card>
    </div>

    <div class="mb-4 grid gap-4 md:grid-cols-2">
        @foreach ([['Today', $today], ['This month', $month]] as [$label, $counts])
            <x-card :title="$label">
                <div class="grid grid-cols-3 gap-2">
                    <x-stat label="Dispatch" :value="$counts['dispatches']" tone="blue" />
                    <x-stat label="Return" :value="$counts['returns']" tone="green" />
                    <x-stat label="Damaged" :value="$counts['damaged']" tone="red" />
                </div>
            </x-card>
        @endforeach
    </div>

    <x-card title="Date filter" class="mb-4">
        <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-2 gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <x-field label="From" name="from">
                <x-input name="from" type="date" :value="$from->toDateString()" />
            </x-field>
            <x-field label="To" name="to">
                <x-input name="to" type="date" :value="$to->toDateString()" />
            </x-field>
            <x-button class="col-span-2 sm:col-span-1">Apply</x-button>
        </form>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach ($presets as $preset)
                <a href="{{ route('dashboard', ['from' => $preset['from'], 'to' => $preset['to']]) }}"
                   @class([
                       'rounded-full border px-3 py-1 text-sm',
                       'border-brand-600 bg-brand-50 font-medium text-brand-700' => $preset['from'] === $from->toDateString() && $preset['to'] === $to->toDateString(),
                       'border-slate-300 text-slate-600 hover:bg-slate-50' => ! ($preset['from'] === $from->toDateString() && $preset['to'] === $to->toDateString()),
                   ])>{{ $preset['label'] }}</a>
            @endforeach
        </div>
    </x-card>

    <x-card :title="'Platform wise · '.$rangeLabel" class="mb-4" :padded="false">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-2 font-medium">Platform</th>
                        <th class="px-4 py-2 text-right font-medium">Dispatch</th>
                        <th class="px-4 py-2 text-right font-medium">Return</th>
                        <th class="px-4 py-2 text-right font-medium">Damaged</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 tabular-nums">
                    @foreach ($platforms as $row)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $row['platform']->label() }}</td>
                            <td class="px-4 py-3 text-right">{{ $row['dispatches'] }}</td>
                            <td class="px-4 py-3 text-right">{{ $row['returns'] }}</td>
                            <td class="px-4 py-3 text-right">{{ $row['damaged'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-slate-200 font-semibold tabular-nums">
                    <tr>
                        <td class="px-4 py-3">Total</td>
                        <td class="px-4 py-3 text-right">{{ $range['dispatches'] }}</td>
                        <td class="px-4 py-3 text-right">{{ $range['returns'] }}</td>
                        <td class="px-4 py-3 text-right">{{ $range['damaged'] }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <p class="px-4 pb-3 text-xs text-slate-500">Return includes damaged returns.</p>
    </x-card>

    @if ($lowStock->isNotEmpty())
        <x-card title="Low stock alert" class="mb-4 border-amber-200" :padded="false">
            <ul class="divide-y divide-slate-100">
                @foreach ($lowStock as $product)
                    <li class="flex items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $product->name }}</p>
                            <p class="text-xs text-slate-500">Alert level: {{ $product->low_stock_level }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            @if ($product->stock === 0)
                                <x-badge tone="red">Out of stock</x-badge>
                            @else
                                <x-badge tone="amber">{{ $product->stock }} left</x-badge>
                            @endif
                            <a href="{{ route('stock.create', ['product' => $product->id]) }}" class="text-sm font-medium text-brand-700">Add stock</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif

    <x-card :title="'Recent scans · '.$rangeLabel" class="mb-4" :padded="false">
        <x-slot:action>
            <a href="{{ route('scans.index', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="font-medium text-brand-700">View all</a>
        </x-slot:action>
        <x-scan-list :scans="$recentScans" empty="No scans in this date range." />
    </x-card>

    <x-card title="Current stock" :padded="false">
        @if ($products->isEmpty())
            <p class="px-4 py-8 text-center text-sm text-slate-500">
                No products yet. <a href="{{ route('products.create') }}" class="font-medium text-brand-700">Add your first product</a>.
            </p>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($products as $product)
                    <li class="flex items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $product->name }}</p>
                            <p class="text-xs text-slate-500">{{ number_format($product->weight_grams) }} g</p>
                        </div>
                        <p @class(['text-lg font-semibold tabular-nums', 'text-red-700' => $product->isLowOnStock()])>{{ $product->stock }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</x-layouts.app>
