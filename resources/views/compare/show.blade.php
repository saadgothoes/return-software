<x-layouts.app title="Compare Result">
    <x-page-header title="Compare Result" icon="compare" :subtitle="$platform->label().' · '.$result['file']">
        <x-slot:actions>
            <x-export-button :href="route('compare.export', $key)" label="Export missing" />
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 grid grid-cols-3 gap-3">
        <x-stat label="In sheet" :value="$result['total']" icon="layers" tone="indigo" />
        <x-stat label="Returned" :value="$result['matched']" icon="check" tone="green" />
        <x-stat label="Not returned" :value="count($result['missing'])" icon="alert" tone="red" />
    </div>

    <p class="mb-3 text-sm text-slate-500">IDs were read from the "{{ $result['id_column'] }}" column. Wrong column? Compare again and type the right heading.</p>

    <x-card title="Not in our return list" icon="alert" tone="red" :padded="false">
        @if ($result['missing'] === [])
            <p class="px-5 py-10 text-center text-sm text-slate-500">Every parcel in this sheet has been returned.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase">
                        <tr>
                            @foreach ($result['headings'] as $heading)
                                <th scope="col" class="px-4 py-3 whitespace-nowrap">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($result['missing'] as $row)
                            <tr>
                                @foreach ($row as $cell)
                                    <td class="px-4 py-3 whitespace-nowrap">{{ $cell }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    <x-button :href="route('compare.create')" variant="secondary" class="mt-4 w-full">Compare another sheet</x-button>
</x-layouts.app>
