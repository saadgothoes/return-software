<x-layouts.app title="Dashboard">
    <x-page-header title="Dashboard" icon="dashboard" :subtitle="now()->format('l, d M Y')">
        <x-slot:actions>
            <x-export-button :href="route('scans.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()])" label="Export scans" />
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ([
            ['returns.create', 'Return Scan', 'Scan returned parcel', 'return', 'from-emerald-500 to-teal-600 shadow-emerald-500/30'],
            ['dispatch.create', 'Dispatch', 'Send parcels out', 'dispatch', 'from-sky-500 to-blue-600 shadow-blue-500/30'],
            ['stock.create', 'Add Stock', 'New units arrived', 'stock', 'from-amber-400 to-orange-500 shadow-orange-500/30'],
            ['products.create', 'New Product', 'Add to your list', 'products', 'from-fuchsia-500 to-pink-600 shadow-pink-500/30'],
        ] as [$route, $label, $hint, $icon, $gradient])
            <a href="{{ route($route) }}" class="group relative overflow-hidden max-sm:flex max-sm:items-center max-sm:gap-2.5 rounded-3xl bg-linear-to-br p-3 text-white shadow-lg sm:p-4 transition hover:-translate-y-0.5 active:scale-[0.98] {{ $gradient }}">
                <span class="pointer-events-none absolute -top-6 -right-6 size-20 rounded-full bg-white/15 transition group-hover:scale-125"></span>
                <span class="relative flex size-10 shrink-0 items-center justify-center rounded-2xl bg-white/20"><x-icon :name="$icon" class="size-5" /></span>
                <p class="relative leading-tight font-bold sm:mt-3">{{ $label }}</p>
                <p class="relative hidden text-xs text-white/90 sm:block">{{ $hint }}</p>
            </a>
        @endforeach
    </div>

    <div class="mb-5 grid grid-cols-3 gap-3">
        <x-stat label="Products" :value="$productCount" icon="products" tone="violet" />
        <x-stat label="Units in stock" :value="number_format($unitsInStock)" icon="layers" tone="indigo" />
        <x-stat label="Low stock" :value="$lowStock->count()" icon="bell" :tone="$lowStock->isNotEmpty() ? 'amber' : 'green'" />
    </div>

    <x-card title="Products and stock" icon="layers" tone="green" class="mb-5" :padded="false" data-product-list>
        <x-slot:action>
            <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1 font-semibold text-indigo-700">Manage <x-icon name="arrow-right" class="size-4" /></a>
        </x-slot:action>

        @if ($products->isEmpty())
            <div class="flex flex-col items-center gap-3 px-5 py-10 text-center">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><x-icon name="products" class="size-6" /></span>
                <p class="text-sm text-slate-500">No products yet.</p>
                <x-button :href="route('products.create')" class="text-sm"><x-icon name="plus" class="size-4" /> Add your first product</x-button>
            </div>
        @else
            <div class="flex flex-col gap-2 px-4 pb-4 sm:flex-row sm:px-5">
                <div class="relative grow">
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
                    <input type="search" data-product-search aria-label="Search products" placeholder="Search products" autocomplete="off"
                           class="block w-full min-w-0 rounded-2xl border border-slate-200 bg-slate-50/70 py-3 pr-4 pl-12 transition placeholder:text-slate-500 focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                </div>
                @if ($lowStock->isNotEmpty())
                    <button type="button" data-product-low aria-pressed="false" class="inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-2xl bg-amber-100 px-4 text-sm font-bold text-amber-800 transition hover:bg-amber-200 aria-pressed:bg-linear-to-r aria-pressed:from-amber-600 aria-pressed:to-orange-600 aria-pressed:text-white"><x-icon name="bell" class="size-4" /> Low stock only ({{ $lowStock->count() }})</button>
                @endif
            </div>

            <ul class="grid border-t border-slate-100 md:grid-cols-2">
                @foreach ($products as $product)
                    <li data-product="{{ mb_strtolower($product->name.' '.$product->sku) }}" @if ($product->isLowOnStock()) data-low @endif class="flex items-center gap-1 border-b border-slate-100 pr-2 transition hover:bg-slate-50/70 md:odd:border-r">
                        <a href="{{ route('products.show', $product) }}" class="flex min-w-0 grow items-center gap-3 py-3 pl-4 sm:pl-5">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-indigo-500 to-fuchsia-500 text-sm font-bold text-white">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</span>
                            <span class="line-clamp-2 min-w-0 grow font-semibold break-words text-slate-900">{{ $product->name }}</span>
                            <x-stock-level :product="$product" />
                        </a>
                        <a href="{{ route('stock.create', ['product' => $product->id]) }}" aria-label="Add stock to {{ $product->name }}" title="Add stock" class="flex size-11 shrink-0 items-center justify-center rounded-xl text-indigo-700 hover:bg-indigo-100"><x-icon name="plus" /></a>
                    </li>
                @endforeach
            </ul>
            <p data-product-none hidden class="px-5 py-8 text-center text-sm text-slate-500">No product matches.</p>
            <button type="button" data-product-more hidden class="w-full cursor-pointer py-4 text-sm font-bold text-indigo-700 hover:bg-indigo-50">Show all {{ $productCount }} products</button>
        @endif
    </x-card>

    <x-card title="Today and this month" icon="trending" class="mb-5">
        <table class="w-full tabular-nums">
            <thead class="text-xs text-slate-500">
                <tr>
                    <td></td>
                    <th scope="col" class="pb-2 text-right font-semibold">Dispatch</th>
                    <th scope="col" class="pb-2 text-right font-semibold">Return</th>
                    <th scope="col" class="pb-2 text-right font-semibold">Damaged</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 border-t border-slate-100">
                @foreach (['Today' => $today, 'This month' => $month] as $label => $counts)
                    <tr>
                        <th scope="row" class="py-3 text-left text-sm font-semibold text-slate-700">{{ $label }}</th>
                        <td class="text-right text-xl font-extrabold text-sky-700">{{ number_format($counts['dispatches']) }}</td>
                        <td class="text-right text-xl font-extrabold text-emerald-700">{{ number_format($counts['returns']) }}</td>
                        <td class="text-right text-xl font-extrabold text-rose-700">{{ number_format($counts['damaged']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-card>

    <x-card :title="'By courier · '.$rangeLabel" icon="pie" tone="violet" class="mb-5">
        @php
            $platformStyles = [
                'daraz' => ['bg-orange-50 ring-orange-200', 'bg-orange-500', 'text-orange-700'],
                'digidukaan' => ['bg-emerald-50 ring-emerald-200', 'bg-emerald-500', 'text-emerald-700'],
                'markaz' => ['bg-violet-50 ring-violet-200', 'bg-violet-500', 'text-violet-700'],
            ];
            $maxDispatches = max(1, $range['dispatches']);
            /* On the 1st, "Today" and "This month" are the same dates: only one is marked. */
            $activePreset = collect($presets)->search(fn (array $preset): bool => $preset['from'] === $from->toDateString() && $preset['to'] === $to->toDateString());
        @endphp
        <div class="mb-3 flex flex-wrap gap-2">
            @foreach ($presets as $index => $preset)
                <a href="{{ route('dashboard', ['from' => $preset['from'], 'to' => $preset['to']]) }}" @if ($index === $activePreset) aria-current="true" @endif
                   @class([
                       'rounded-full px-3.5 py-2 text-sm font-semibold transition',
                       'bg-linear-to-r from-indigo-600 to-violet-600 text-white shadow-md shadow-indigo-500/30' => $index === $activePreset,
                       'bg-slate-100 text-slate-600 hover:bg-slate-200' => $index !== $activePreset,
                   ])>{{ $preset['label'] }}</a>
            @endforeach
        </div>
        <details class="mb-4" @if ($errors->hasAny(['from', 'to']) || $activePreset === false) open @endif>
            <summary class="cursor-pointer py-1 text-sm font-semibold text-indigo-700">Choose other dates</summary>
            <form method="GET" action="{{ route('dashboard') }}" class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <x-field label="From" name="from">
                    <x-input name="from" type="date" :value="$from->toDateString()" />
                </x-field>
                <x-field label="To" name="to">
                    <x-input name="to" type="date" :value="$to->toDateString()" />
                </x-field>
                <x-button class="col-span-2 sm:col-span-1">Apply</x-button>
            </form>
        </details>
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

    <x-card :title="'Recent scans · '.$rangeLabel" icon="history" tone="blue" class="mb-5" :padded="false">
        <x-slot:action>
            <a href="{{ route('scans.index', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="inline-flex items-center gap-1 font-semibold text-indigo-600">View all <x-icon name="arrow-right" class="size-4" /></a>
        </x-slot:action>
        <form method="GET" action="{{ route('scans.index') }}" class="flex gap-2 px-4 pb-3 sm:px-5">
            <label for="qr-search" class="sr-only">Search by QR ID</label>
            <div class="relative grow">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
                <input id="qr-search" type="search" name="qr" placeholder="Find a parcel by QR ID" autocomplete="off" required
                       class="block w-full min-w-0 rounded-2xl border border-slate-200 bg-slate-50/70 py-3 pr-4 pl-12 text-slate-900 transition placeholder:text-slate-500 focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
            </div>
            <x-button variant="secondary" class="px-4">Find</x-button>
        </form>
        <x-scan-list :scans="$recentScans->take(5)" empty="No scans in this date range." />
    </x-card>
</x-layouts.app>
