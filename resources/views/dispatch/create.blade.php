<x-layouts.app title="Dispatch">
    <x-page-header title="Dispatch" icon="dispatch" subtitle="Pick the product, the quantity and the courier.">
        <x-slot:actions>
            <x-export-button :href="route('scans.export', ['type' => 'dispatch'])" label="Export dispatches" />
        </x-slot:actions>
    </x-page-header>

    <x-section-tabs section="dispatch" />

    <div class="mb-4 grid grid-cols-4 gap-1.5 sm:gap-2.5">
        <x-stat label="Today" :value="$todayByPlatform->sum('dispatches')" icon="check" tone="blue" />
        <x-stat label="Daraz" :value="$todayByPlatform[0]['dispatches']" tone="amber" />
        <x-stat label="DigiDukaan" :value="$todayByPlatform[1]['dispatches']" tone="green" />
        <x-stat label="Markaz" :value="$todayByPlatform[2]['dispatches']" tone="violet" />
    </div>

    @if ($products->isEmpty())
        <x-alert type="info">
            You need a product first. <a href="{{ route('products.create') }}" class="font-semibold underline">Add a product</a>.
        </x-alert>
    @else
        <x-card>
            <form method="POST" action="{{ route('dispatch.store') }}" class="space-y-5">
                @csrf

                <x-field label="Product" name="product_id">
                    <x-select name="product_id" required>
                        <option value="">Select a product</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" data-label="{{ $product->name }}" data-hint="{{ $product->stock < 1 ? 'out of stock' : 'stock '.$product->stock }}" @disabled($product->stock < 1) @selected((string) old('product_id', $defaults['product_id'] ?? null) === (string) $product->id)>
                                {{ $product->name }} ({{ $product->stock < 1 ? 'out of stock' : 'stock '.$product->stock }})
                            </option>
                        @endforeach
                    </x-select>
                </x-field>

                <x-field label="How many parcels?" name="quantity">
                    <div class="mb-2.5 grid grid-cols-4 gap-2.5">
                        @foreach ([1, 2, 3, 5, 10, 20, 50, 100] as $amount)
                            <button type="button" data-fill="quantity" data-value="{{ $amount }}" class="rounded-2xl bg-slate-50 py-3 text-base font-bold text-slate-700 ring-1 ring-slate-200 transition active:scale-[0.98] aria-pressed:bg-indigo-600 aria-pressed:text-white aria-pressed:ring-indigo-600">{{ $amount }}</button>
                        @endforeach
                    </div>
                    <x-input name="quantity" type="number" inputmode="numeric" min="1" :value="old('quantity')" placeholder="Or type the number" required />
                </x-field>

                <x-courier-picker :platforms="$platforms" :selected="old('platform', $defaults['platform'] ?? null)" />

                <x-button class="w-full py-4 text-lg"><x-icon name="check" class="size-6" /> Save dispatch</x-button>
            </form>
        </x-card>
    @endif
</x-layouts.app>
