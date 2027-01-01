<x-layouts.app title="Scan History">
    <x-page-header title="Scan History" icon="history" :subtitle="number_format($scans->total()).' '.\Illuminate\Support\Str::plural('entry', $scans->total())">
        <x-slot:actions>
            <x-export-button :href="route('scans.export', request()->query())" />
        </x-slot:actions>
    </x-page-header>

    <x-section-tabs section="dispatch" />

    <x-card title="Filter" icon="filter" class="mb-5">
        <form method="GET" action="{{ route('scans.index') }}" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-[2fr_1fr_1fr_1fr_1fr_auto] lg:items-end">
            <x-field label="QR ID" name="qr" class="col-span-2 sm:col-span-3 lg:col-span-1">
                <x-input name="qr" type="search" :value="request('qr')" autocomplete="off" placeholder="Search by QR ID" />
            </x-field>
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
            <x-field label="Type" name="type">
                <x-select name="type">
                    <option value="">All</option>
                    <option value="dispatch" @selected(request('type') === 'dispatch')>Dispatch</option>
                    <option value="return" @selected(request('type') === 'return')>Return</option>
                    <option value="damaged" @selected(request('type') === 'damaged')>Damaged</option>
                </x-select>
            </x-field>
            <x-button class="col-span-2 sm:col-span-1">Filter</x-button>
        </form>
    </x-card>

    <x-card title="Scans" icon="qr" tone="blue" :padded="false">
        <x-scan-list :scans="$scans" empty="No scans match these filters." />
    </x-card>

    <div class="mt-4">{{ $scans->links() }}</div>
</x-layouts.app>
