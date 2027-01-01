<x-layouts.app title="Damage List">
    <x-page-header title="Damage List" icon="damage" :subtitle="$damages->total().' damaged '.\Illuminate\Support\Str::plural('parcel', $damages->total())">
        <x-slot:actions>
            <x-export-button :href="route('damages.export', request()->query())" />
        </x-slot:actions>
    </x-page-header>

    <x-section-tabs section="returns" />

    <x-card title="Filter" icon="filter" class="mb-5">
        <form method="GET" action="{{ route('damages.index') }}" class="grid grid-cols-2 gap-3 sm:grid-cols-[1fr_1fr_1fr_auto] sm:items-end">
            <x-field label="From" name="from">
                <x-input name="from" type="date" :value="request('from')" />
            </x-field>
            <x-field label="To" name="to">
                <x-input name="to" type="date" :value="request('to')" />
            </x-field>
            <x-field label="Platform" name="platform">
                <x-select name="platform">
                    <option value="">All</option>
                    @foreach ($platforms as $platform)
                        <option value="{{ $platform->value }}" @selected(request('platform') === $platform->value)>{{ $platform->label() }}</option>
                    @endforeach
                </x-select>
            </x-field>
            <x-button class="col-span-2 sm:col-span-1">Filter</x-button>
        </form>
    </x-card>

    <x-card title="Damaged parcels" icon="damage" tone="red" :padded="false">
        @if ($damages->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-slate-500">No damaged parcels found. 🎉</p>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($damages as $damage)
                    <li class="flex items-start gap-3.5 px-5 py-4">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-linear-to-br from-rose-500 to-red-600 text-white shadow-md shadow-rose-500/30"><x-icon name="damage" class="size-5" /></span>
                        <div class="min-w-0 grow">
                            <div class="flex items-start justify-between gap-3">
                                <p class="font-semibold text-slate-900">{{ $damage->product->name }}</p>
                                <x-platform-badge :platform="$damage->platform" />
                            </div>
                            <p class="mt-0.5 break-all font-mono text-sm font-semibold text-slate-700">{{ $damage->qr_id }}</p>
                            <p class="mt-0.5 text-xs text-slate-400">{{ $damage->scanned_at->format('d M Y, h:i A') }}</p>
                            @if ($damage->note)
                                <p class="mt-2 rounded-xl bg-rose-50 px-3 py-2 text-sm text-rose-900">Note: {{ $damage->note }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    <div class="mt-4">{{ $damages->links() }}</div>
</x-layouts.app>
