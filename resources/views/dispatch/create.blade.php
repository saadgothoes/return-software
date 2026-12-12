<x-layouts.app title="Dispatch">
    <x-page-header title="Dispatch" subtitle="Scan the parcel QR, then choose the product and platform." />

    @if ($qr === null)
        <x-card>
            <x-qr-scanner :url="route('dispatch.create')" :autostart="session('scan_next', false)" />

            <form method="GET" action="{{ route('dispatch.create') }}" class="mt-5 border-t border-slate-100 pt-4">
                <x-field label="Or type the QR ID" name="qr">
                    <div class="flex gap-2">
                        <x-input name="qr" autocomplete="off" autocapitalize="off" spellcheck="false" required />
                        <x-button variant="secondary" class="px-4">Next</x-button>
                    </div>
                </x-field>
            </form>
        </x-card>
    @elseif ($existing)
        <x-alert type="error" title="This QR was already dispatched">
            <span class="break-all font-mono">{{ $qr }}</span> went out on {{ $existing->scanned_at->format('d M Y, h:i A') }}
            as {{ $existing->product->name }} on {{ $existing->platform->label() }}. A QR can only be dispatched once.
        </x-alert>

        <x-button :href="route('dispatch.create')" class="mt-4 w-full">Scan another QR</x-button>
    @elseif ($products->isEmpty())
        <x-alert type="info">
            You need a product first. <a href="{{ route('products.create') }}" class="font-semibold underline">Add a product</a>.
        </x-alert>
    @else
        <x-card>
            <div class="mb-4 flex items-start justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500">Scanned QR ID</p>
                    <p class="break-all font-mono text-sm font-semibold">{{ $qr }}</p>
                </div>
                <a href="{{ route('dispatch.create') }}" class="shrink-0 text-sm font-medium text-brand-700">Change</a>
            </div>

            <form method="POST" action="{{ route('dispatch.store') }}" class="space-y-5">
                @csrf
                <input type="hidden" name="qr_id" value="{{ $qr }}">
                @error('qr_id')
                    <x-alert type="error">{{ $message }}</x-alert>
                @enderror

                <x-field label="Product" name="product_id">
                    <x-select name="product_id" required>
                        <option value="">Select a product</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @disabled($product->stock < 1) @selected((string) old('product_id', $defaults['product_id'] ?? null) === (string) $product->id)>
                                {{ $product->name }} ({{ $product->stock < 1 ? 'out of stock' : 'stock '.$product->stock }})
                            </option>
                        @endforeach
                    </x-select>
                </x-field>

                <fieldset>
                    <legend class="block text-sm font-medium text-slate-700">Platform</legend>
                    <div class="mt-1 grid grid-cols-3 gap-2">
                        @foreach ($platforms as $platform)
                            <label class="cursor-pointer">
                                <input type="radio" name="platform" value="{{ $platform->value }}" class="peer sr-only" required
                                       @checked(old('platform', $defaults['platform'] ?? null) === $platform->value)>
                                <span class="block rounded-xl border border-slate-300 bg-white px-2 py-3.5 text-center text-sm font-semibold text-slate-700 shadow-sm peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ $platform->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('platform')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </fieldset>

                <x-button class="w-full py-4">Dispatch parcel</x-button>
            </form>
        </x-card>
    @endif
</x-layouts.app>
