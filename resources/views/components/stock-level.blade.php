@props(['product'])

{{-- The one way a product's stock is shown in lists: green when fine, amber when low, red when gone. --}}
@if ($product->stock < 1)
    <span {{ $attributes->merge(['class' => 'shrink-0 rounded-xl bg-rose-100 px-2.5 py-1.5 text-xs font-bold whitespace-nowrap text-rose-700']) }}>Out of stock</span>
@else
    <span {{ $attributes->class(['shrink-0 rounded-xl px-2.5 py-1 text-base font-extrabold whitespace-nowrap tabular-nums', 'bg-amber-100 text-amber-800' => $product->isLowOnStock(), 'bg-emerald-100 text-emerald-800' => ! $product->isLowOnStock()]) }}>{{ number_format($product->stock) }}<span class="text-xs font-semibold"> {{ $product->isLowOnStock() ? 'left' : 'in stock' }}</span></span>
@endif
