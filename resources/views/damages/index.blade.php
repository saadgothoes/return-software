<x-layouts.app title="Damage List">
    <x-page-header title="Damage List" :subtitle="$damages->total().' damaged '.\Illuminate\Support\Str::plural('parcel', $damages->total())" />

    <x-card class="mb-4">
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

    <x-card :padded="false">
        @if ($damages->isEmpty())
            <p class="px-4 py-10 text-center text-sm text-slate-500">No damaged parcels found.</p>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($damages as $damage)
                    <li class="px-4 py-3">
                        <div class="flex items-center justify-between gap-3">
                            <p class="font-medium">{{ $damage->product->name }}</p>
                            <x-badge>{{ $damage->platform->label() }}</x-badge>
                        </div>
                        <p class="mt-0.5 break-all font-mono text-sm text-slate-700">{{ $damage->qr_id }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $damage->scanned_at->format('d M Y, h:i A') }}</p>
                        @if ($damage->note)
                            <p class="mt-1 text-sm text-slate-600">Note: {{ $damage->note }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    <div class="mt-4">{{ $damages->links() }}</div>
</x-layouts.app>
