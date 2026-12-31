<x-layouts.app title="Add Stock">
    <x-page-header title="Add Stock" icon="stock" subtitle="Choose a product and enter how many units arrived." />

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
            @if ($recent->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-slate-500">Nothing added yet.</p>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($recent as $addition)
                        <li class="flex items-center gap-3 px-5 py-3.5">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-amber-400 to-orange-500 text-white"><x-icon name="stock" class="size-5" /></span>
                            <div class="min-w-0 grow">
                                <p class="truncate font-semibold">{{ $addition->product->name }}</p>
                                <p class="text-xs text-slate-500">{{ $addition->created_at->format('d M Y, h:i A') }}@if ($addition->note) · {{ $addition->note }}@endif</p>
                            </div>
                            <span class="rounded-xl bg-emerald-100 px-3 py-1 text-sm font-extrabold tabular-nums text-emerald-700">+{{ number_format($addition->quantity) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    @endif
</x-layouts.app>
