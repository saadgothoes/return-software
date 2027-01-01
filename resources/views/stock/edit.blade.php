<x-layouts.app title="Fix Stock Entry">
    <x-page-header title="Fix Stock Entry" icon="edit" :subtitle="$addition->product->name.' · added '.$addition->created_at->format('d M Y, h:i A')" />

    <x-card class="mb-4">
        <p class="mb-4 text-sm text-slate-600">Current stock: <strong>{{ number_format($addition->product->stock) }}</strong>. Enter the quantity that really arrived.</p>

        <form method="POST" action="{{ route('stock.update', $addition) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <x-field label="Correct quantity" name="quantity">
                <x-input name="quantity" type="number" inputmode="numeric" min="1" max="1000000" step="1" :value="old('quantity', $addition->quantity)" required />
            </x-field>

            <x-field label="Note (optional)" name="note">
                <x-input name="note" :value="old('note', $addition->note)" maxlength="255" />
            </x-field>

            <x-button class="w-full py-4"><x-icon name="check" class="size-5" /> Save</x-button>
        </form>
    </x-card>

    <form method="POST" action="{{ route('stock.destroy', $addition) }}" onsubmit="return confirm('Delete this stock entry? Its units are removed from stock.')">
        @csrf
        @method('DELETE')
        <x-button variant="danger" class="w-full"><x-icon name="x" class="size-5" /> Delete this entry</x-button>
    </form>
</x-layouts.app>
