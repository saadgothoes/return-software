<x-layouts.app title="Add Stock">
    <x-page-header title="Add Stock" icon="stock" subtitle="Choose a product and enter how many units arrived." />

    <x-section-tabs section="products" />

    @if ($products->isEmpty())
        <x-alert type="info">
            You need a product first. <a href="{{ route('products.create') }}" class="font-semibold underline">Add a product</a>.
        </x-alert>
    @else
        <x-card class="mb-6">
            <form method="POST" action="{{ route('stock.store') }}" class="space-y-4">
                @csrf

                <x-field label="Product" name="product_id">
                    <x-select name="product_id" required>
                        <option value="">Select a product</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected((string) old('product_id', request('product')) === (string) $product->id)>
                                {{ $product->name }} (stock {{ $product->stock }})
                            </option>
                        @endforeach
                    </x-select>
                </x-field>

                <x-field label="Quantity" name="quantity">
                    <x-input name="quantity" type="number" inputmode="numeric" min="1" max="1000000" step="1" :value="old('quantity')" required />
                </x-field>

                <x-field label="Note (optional)" name="note">
                    <x-input name="note" :value="old('note')" maxlength="255" placeholder="e.g. new batch from supplier" />
                </x-field>

                <x-button class="w-full py-4"><x-icon name="plus" class="size-5" /> Add to stock</x-button>
            </form>
        </x-card>

        <x-card title="Recent stock additions" icon="history" tone="green" :padded="false">
            <x-stock-history :additions="$recent" empty="Nothing added yet." />
        </x-card>
    @endif
</x-layouts.app>
