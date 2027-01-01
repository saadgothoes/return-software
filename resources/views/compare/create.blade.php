<x-layouts.app title="Compare Returns">
    <x-page-header title="Compare Returns" icon="compare" subtitle="Find parcels in the courier sheet that never came back." />

    <x-card>
        <form method="POST" action="{{ route('compare.store') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <x-field label="Courier" name="platform">
                <x-select name="platform" required>
                    <option value="">Select the courier of this sheet</option>
                    @foreach ($platforms as $platform)
                        <option value="{{ $platform->value }}" @selected(old('platform') === $platform->value)>{{ $platform->label() }}</option>
                    @endforeach
                </x-select>
            </x-field>

            <x-field label="Courier sheet" name="sheet" hint="Excel, CSV, ODS or text file, up to 10 MB.">
                <x-input name="sheet" type="file" required />
            </x-field>

            <x-field label="ID column (optional)" name="id_column" hint="Leave empty to detect it automatically.">
                <x-input name="id_column" :value="old('id_column')" placeholder="e.g. Tracking Number" />
            </x-field>

            <x-button class="w-full py-4 text-lg"><x-icon name="search" class="size-6" /> Compare</x-button>
        </form>
    </x-card>
</x-layouts.app>
