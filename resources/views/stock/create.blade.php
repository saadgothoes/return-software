<x-layouts.app title="Add Stock">
    <x-page-header title="Add Stock" subtitle="Choose a product and enter how many units arrived." />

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

                <x-button class="w-full">Add to stock</x-button>
            </form>
        </x-card>

        <x-card title="Recent stock additions" :padded="false">
            @if ($recent->isEmpty())
                <p class="px-4 py-8 text-center text-sm text-slate-500">Nothing added yet.</p>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($recent as $addition)
                        <li class="flex items-center justify-between gap-3 px-4 py-3">
                            <div class="min-w-0">
                                <p class="truncate font-medium">{{ $addition->product->name }}</p>
                                <p class="text-xs text-slate-500">{{ $addition->created_at->format('d M Y, h:i A') }}@if ($addition->note) · {{ $addition->note }}@endif</p>
                            </div>
                            <p class="font-semibold tabular-nums text-emerald-700">+{{ number_format($addition->quantity) }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    @endif
</x-layouts.app>
