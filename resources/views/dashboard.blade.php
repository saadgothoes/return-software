<x-layouts.app title="Dashboard">
    <x-page-header title="Dashboard" icon="dashboard" :subtitle="now()->format('l, d M Y')">
        <x-slot:actions>
            <x-export-button :href="route('scans.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()])" label="Export scans" />
        </x-slot:actions>
    </x-page-header>

    <x-card class="mb-5">
        <form method="GET" action="{{ route('scans.index') }}" class="flex gap-2">
            <label for="qr-search" class="sr-only">Search by QR ID</label>
            <div class="relative grow">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
                <input id="qr-search" type="search" name="qr" placeholder="Search by QR ID" autocomplete="off" required
                       class="block w-full min-w-0 rounded-2xl border border-slate-200 bg-slate-50/70 py-3 pr-4 pl-12 text-slate-900 transition placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
            </div>
            <x-button class="px-5"><span class="hidden sm:inline">Search</span><x-icon name="arrow-right" class="size-5 sm:hidden" /></x-button>
        </form>
    </x-card>

    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ([
            ['returns.create', 'Return Scan', 'Scan returned parcel', 'return', 'from-emerald-500 to-teal-600 shadow-emerald-500/30'],
            ['dispatch.create', 'Dispatch', 'Send parcels out', 'dispatch', 'from-sky-500 to-blue-600 shadow-blue-500/30'],
            ['stock.create', 'Add Stock', 'New units arrived', 'stock', 'from-amber-400 to-orange-500 shadow-orange-500/30'],
            ['damages.index', 'Damage List', 'Damaged returns', 'damage', 'from-rose-500 to-pink-600 shadow-rose-500/30'],
        ] as [$route, $label, $hint, $icon, $gradient])
            <a href="{{ route($route) }}" class="group relative overflow-hidden rounded-3xl bg-linear-to-br p-3 text-white sm:p-4 shadow-lg transition hover:-translate-y-0.5 active:scale-[0.98] {{ $gradient }}">
                <span class="pointer-events-none absolute -top-6 -right-6 size-20 rounded-full bg-white/15 transition group-hover:scale-125"></span>
                <span class="relative flex size-10 items-center justify-center rounded-2xl bg-white/20"><x-icon :name="$icon" class="size-5" /></span>
                <p class="relative mt-2 font-bold sm:mt-3">{{ $label }}</p>
                <p class="relative text-xs text-white/80">{{ $hint }}</p>
            </a>
        @endforeach
    </div>

    <div class="mb-5 grid grid-cols-3 gap-3">
        <x-stat label="Products" :value="$productCount" icon="products" tone="violet" />
        <x-stat label="Units in stock" :value="number_format($unitsInStock)" icon="layers" tone="indigo" />
        <x-stat label="Low stock" :value="$lowStock->count()" icon="bell" :tone="$lowStock->isNotEmpty() ? 'amber' : 'green'" />
    </div>

    <div class="mb-5 grid gap-5 md:grid-cols-2">
        @foreach ([['Today', $today, 'calendar'], ['This month', $month, 'trending']] as [$label, $counts, $icon])
            <x-card :title="$label" :icon="$icon">
                <div class="grid grid-cols-3 gap-2.5">
                    <x-stat label="Dispatch" :value="$counts['dispatches']" tone="blue" />
                    <x-stat label="Return" :value="$counts['returns']" tone="green" />
                    <x-stat label="Damaged" :value="$counts['damaged']" tone="red" />
                </div>
            </x-card>
        @endforeach
    </div>

    <x-card title="Date filter" icon="filter" class="mb-5">
        <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-2 gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <x-field label="From" name="from">
                <x-input name="from" type="date" :value="$from->toDateString()" />
            </x-field>
            <x-field label="To" name="to">
                <x-input name="to" type="date" :value="$to->toDateString()" />
            </x-field>
            <x-button class="col-span-2 sm:col-span-1">Apply</x-button>
        </form>
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach ($presets as $preset)
                @php
                    $isActive = $preset['from'] === $from->toDateString() && $preset['to'] === $to->toDateString();
                @endphp
                <a href="{{ route('dashboard', ['from' => $preset['from'], 'to' => $preset['to']]) }}"
                   @class([
                       'rounded-full px-3.5 py-1.5 text-sm font-semibold transition',
                       'bg-linear-to-r from-indigo-600 to-violet-600 text-white shadow-md shadow-indigo-500/30' => $isActive,
                       'bg-slate-100 text-slate-600 hover:bg-slate-200' => ! $isActive,
                   ])>{{ $preset['label'] }}</a>
            @endforeach
        </div>
    </x-card>

    <x-card :title="'Platform wise · '.$rangeLabel" icon="pie" tone="violet" class="mb-5">
        @php
            $platformStyles = [
                'daraz' => ['bg-orange-50 ring-orange-200', 'bg-orange-500', 'text-orange-700'],
                'digidukaan' => ['bg-emerald-50 ring-emerald-200', 'bg-emerald-500', 'text-emerald-700'],
                'markaz' => ['bg-violet-50 ring-violet-200', 'bg-violet-500', 'text-violet-700'],
            ];
            $maxDispatches = max(1, $range['dispatches']);
        @endphp
        <div class="grid gap-3 md:grid-cols-3">
            @foreach ($platforms as $row)
                @php
                    [$box, $bar, $text] = $platformStyles[$row['platform']->value];
                @endphp
                <div class="rounded-2xl p-4 ring-1 {{ $box }}">
                    <div class="flex items-center justify-between">
                        <p class="flex items-center gap-2 font-bold {{ $text }}"><span class="size-2.5 rounded-full {{ $bar }}"></span>{{ $row['platform']->label() }}</p>
                        <p class="text-xs font-semibold text-slate-500">{{ round($row['dispatches'] / $maxDispatches * 100) }}% of dispatch</p>
                    </div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-white">
                        <div class="h-full rounded-full {{ $bar }}" style="width: {{ $row['dispatches'] / $maxDispatches * 100 }}%"></div>
                    </div>
                    <dl class="mt-3 grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-xl bg-white/70 py-2"><dt class="text-[11px] font-semibold text-slate-500">Dispatch</dt><dd class="text-lg font-extrabold tabular-nums text-sky-700">{{ $row['dispatches'] }}</dd></div>
                        <div class="rounded-xl bg-white/70 py-2"><dt class="text-[11px] font-semibold text-slate-500">Return</dt><dd class="text-lg font-extrabold tabular-nums text-emerald-700">{{ $row['returns'] }}</dd></div>
                        <div class="rounded-xl bg-white/70 py-2"><dt class="text-[11px] font-semibold text-slate-500">Damaged</dt><dd class="text-lg font-extrabold tabular-nums text-rose-700">{{ $row['damaged'] }}</dd></div>
                    </dl>
                </div>
            @endforeach
        </div>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-slate-900 px-4 py-3 text-sm text-white">
            <span class="font-bold">Total</span>
            <span class="flex gap-4 tabular-nums">
                <span>Dispatch <strong class="text-sky-300">{{ $range['dispatches'] }}</strong></span>
                <span>Return <strong class="text-emerald-300">{{ $range['returns'] }}</strong></span>
                <span>Damaged <strong class="text-rose-300">{{ $range['damaged'] }}</strong></span>
            </span>
        </div>
        <p class="mt-2 text-xs text-slate-500">Return includes damaged returns.</p>
    </x-card>

    @if ($lowStock->isNotEmpty())
        <x-card title="Low stock alert" icon="bell" tone="amber" class="mb-5 ring-amber-200" :padded="false">
            <ul class="divide-y divide-slate-100">
                @foreach ($lowStock as $product)
                    <li class="flex items-center justify-between gap-3 px-5 py-3.5">
                        <div class="min-w-0">
                            <a href="{{ route('products.show', $product) }}" class="block truncate font-semibold text-indigo-700 hover:underline">{{ $product->name }}</a>
                            <p class="text-xs text-slate-500">Alert level: {{ $product->low_stock_level }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            @if ($product->stock === 0)
                                <x-badge tone="red">Out of stock</x-badge>
                            @else
                                <x-badge tone="amber">{{ $product->stock }} left</x-badge>
                            @endif
                            <a href="{{ route('stock.create', ['product' => $product->id]) }}" class="inline-flex items-center gap-1 rounded-xl bg-amber-100 px-3 py-1.5 text-xs font-bold text-amber-800 hover:bg-amber-200">
                                <x-icon name="plus" class="size-3.5" /> Add stock
                            </a>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif

    <x-card :title="'Recent scans · '.$rangeLabel" icon="history" tone="blue" class="mb-5" :padded="false">
        <x-slot:action>
            <a href="{{ route('scans.index', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="inline-flex items-center gap-1 font-semibold text-indigo-600">View all <x-icon name="arrow-right" class="size-4" /></a>
        </x-slot:action>
        <x-scan-list :scans="$recentScans" empty="No scans in this date range." />
    </x-card>

    <x-card title="Current stock" icon="layers" tone="green" :padded="false">
        @if ($products->isEmpty())
            <div class="flex flex-col items-center gap-3 px-5 py-10 text-center">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><x-icon name="products" class="size-6" /></span>
                <p class="text-sm text-slate-500">No products yet.</p>
                <x-button :href="route('products.create')" class="px-4 py-2.5 text-sm"><x-icon name="plus" class="size-4" /> Add your first product</x-button>
            </div>
        @else
            @php
                $maxStock = max(1, $products->max('stock'));
            @endphp
            <ul class="divide-y divide-slate-100">
                @foreach ($products as $product)
                    @php
                        $low = $product->isLowOnStock();
                    @endphp
                    <li class="px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-indigo-500 to-fuchsia-500 text-sm font-bold text-white">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</span>
                            <div class="min-w-0 grow">
                                <a href="{{ route('products.show', $product) }}" class="block truncate font-semibold text-indigo-700 hover:underline">{{ $product->name }}</a>
                                <p class="text-xs text-slate-500">{{ number_format($product->weight_grams) }} g</p>
                            </div>
                            <p @class(['text-xl font-extrabold tabular-nums', 'text-rose-600' => $low, 'text-slate-900' => ! $low])>{{ $product->stock }}</p>
                        </div>
                        <div class="mt-2 ml-13 h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div @class(['h-full rounded-full', 'bg-linear-to-r from-rose-400 to-red-500' => $low, 'bg-linear-to-r from-emerald-400 to-teal-500' => ! $low]) style="width: {{ max(2, $product->stock / $maxStock * 100) }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</x-layouts.app>
