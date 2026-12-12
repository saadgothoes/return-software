<x-layouts.app title="Edit Product">
    <x-page-header :title="'Edit '.$product->name" />

    <x-card>
        @include('products._form', ['product' => $product, 'action' => route('products.update', $product)])
    </x-card>
</x-layouts.app>
