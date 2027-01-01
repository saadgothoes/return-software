<form method="POST" action="{{ $action }}" class="space-y-4">
    @csrf
    @if ($product->exists)
        @method('PUT')
    @endif

    <x-field label="Product name" name="name">
        <x-input name="name" :value="old('name', $product->name)" maxlength="150" required autocomplete="off" />
    </x-field>

    @if ($product->exists)
        <x-field label="Add more stock (optional)" name="add_stock" :hint="'Current stock: '.$product->stock.'. The number you enter is added to it.'">
            <x-input name="add_stock" type="number" inputmode="numeric" min="1" max="1000000" step="1" :value="old('add_stock')" placeholder="e.g. 50" />
        </x-field>
        <p class="-mt-2 text-sm text-slate-600">Entered too much by mistake? <a href="{{ route('products.show', $product) }}#correct-stock" class="font-semibold text-indigo-700 underline">Lower the stock here</a>.</p>
    @endif

    @unless ($product->exists)
        <x-field label="Stock (units you have now)" name="stock">
            <x-input name="stock" type="number" inputmode="numeric" min="0" max="1000000" step="1" :value="old('stock')" placeholder="e.g. 50" required />
        </x-field>
    @endunless

    <div class="grid gap-4 sm:grid-cols-2">
        <x-field label="Weight (grams)" name="weight_grams">
            <x-input name="weight_grams" type="number" inputmode="numeric" min="1" step="1" :value="old('weight_grams', $product->weight_grams)" required />
        </x-field>

        <x-field label="SKU / code (optional)" name="sku">
            <x-input name="sku" :value="old('sku', $product->sku)" maxlength="60" autocomplete="off" />
        </x-field>

        <x-field label="Cost price, Rs (optional)" name="cost_price">
            <x-input name="cost_price" type="number" inputmode="decimal" min="0" step="0.01" :value="old('cost_price', $product->cost_price)" />
        </x-field>

        <x-field label="Sale price, Rs (optional)" name="sale_price">
            <x-input name="sale_price" type="number" inputmode="decimal" min="0" step="0.01" :value="old('sale_price', $product->sale_price)" />
        </x-field>
    </div>

    <x-field label="Notes (optional)" name="notes">
        <x-textarea name="notes" maxlength="2000">{{ old('notes', $product->notes) }}</x-textarea>
    </x-field>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <x-button variant="secondary" :href="route('products.index')">Cancel</x-button>
        <x-button><x-icon name="check" class="size-5" /> {{ $product->exists ? 'Save changes' : 'Add product' }}</x-button>
    </div>
</form>
