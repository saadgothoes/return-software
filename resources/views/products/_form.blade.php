<form method="POST" action="{{ $action }}" class="space-y-4">
    @csrf
    @if ($product->exists)
        @method('PUT')
    @endif

    <x-field label="Product name" name="name">
        <x-input name="name" :value="old('name', $product->name)" maxlength="150" required autocomplete="off" />
    </x-field>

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

    <x-field label="Low stock alert level" name="low_stock_level" hint="You get a low stock alert on the dashboard when stock is at or below this number.">
        <x-input name="low_stock_level" type="number" inputmode="numeric" min="0" step="1" :value="old('low_stock_level', $product->low_stock_level ?? 5)" required />
    </x-field>

    <x-field label="Notes (optional)" name="notes">
        <x-textarea name="notes" maxlength="2000">{{ old('notes', $product->notes) }}</x-textarea>
    </x-field>

    @if ($product->exists)
        <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600">
            Current stock: <strong>{{ $product->stock }}</strong>. Stock only changes through Add Stock, Dispatch and Return.
        </p>
    @endif

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <x-button variant="secondary" :href="route('products.index')">Cancel</x-button>
        <x-button>{{ $product->exists ? 'Save changes' : 'Add product' }}</x-button>
    </div>
</form>
