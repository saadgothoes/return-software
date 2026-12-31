<x-layouts.app title="Add Product">
    <x-page-header title="Add Product" icon="products" subtitle="Enter the product details once. You can edit them later." />

    <x-card>
        @include('products._form', ['product' => $product, 'action' => route('products.store')])
    </x-card>
</x-layouts.app>
