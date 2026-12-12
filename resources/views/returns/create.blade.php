<x-layouts.app title="Return">
    <x-page-header title="Return" subtitle="Scan the returned parcel QR. The product and platform are found automatically." />

    @if ($qr === null)
        <x-card>
            <x-qr-scanner :url="route('returns.create')" :autostart="session('scan_next', false)" />

            <form method="GET" action="{{ route('returns.create') }}" class="mt-5 border-t border-slate-100 pt-4">
                <x-field label="Or type the QR ID" name="qr">
                    <div class="flex gap-2">
                        <x-input name="qr" autocomplete="off" autocapitalize="off" spellcheck="false" required />
                        <x-button variant="secondary" class="px-4">Next</x-button>
                    </div>
                </x-field>
            </form>
        </x-card>
    @elseif ($dispatch === null)
        <x-alert type="error" title="This QR was never dispatched">
            <span class="break-all font-mono">{{ $qr }}</span> is not in the system as a dispatched parcel, so it cannot be returned.
        </x-alert>

        <x-button :href="route('returns.create')" class="mt-4 w-full">Scan another QR</x-button>
    @elseif ($return)
        <x-alert type="error" title="This parcel was already returned">
            <span class="break-all font-mono">{{ $qr }}</span> was returned on {{ $return->scanned_at->format('d M Y, h:i A') }}
            ({{ $return->return_condition->label() }}). A parcel can only be returned once.
        </x-alert>

        <x-button :href="route('returns.create')" class="mt-4 w-full">Scan another QR</x-button>
    @else
        <x-card>
            <dl class="mb-5 divide-y divide-slate-100 text-sm">
                <div class="flex justify-between gap-4 pb-3">
                    <dt class="text-slate-500">QR ID</dt>
                    <dd class="break-all text-right font-mono font-semibold">{{ $qr }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-slate-500">Product</dt>
                    <dd class="text-right font-semibold">{{ $dispatch->product->name }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-3">
                    <dt class="text-slate-500">Platform</dt>
                    <dd class="text-right font-semibold">{{ $dispatch->platform->label() }}</dd>
                </div>
                <div class="flex justify-between gap-4 pt-3">
                    <dt class="text-slate-500">Dispatched</dt>
                    <dd class="text-right">{{ $dispatch->scanned_at->format('d M Y') }} ({{ $dispatch->scanned_at->diffForHumans() }})</dd>
                </div>
            </dl>

            <form method="POST" action="{{ route('returns.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="qr_id" value="{{ $qr }}">

                @error('qr_id')
                    <x-alert type="error">{{ $message }}</x-alert>
                @enderror

                <x-field label="Note (optional)" name="note">
                    <x-textarea name="note" rows="2" maxlength="500" placeholder="e.g. box torn, screen cracked">{{ old('note') }}</x-textarea>
                </x-field>

                <div class="grid grid-cols-2 gap-3 pt-1">
                    <x-button variant="success" name="condition" value="good" class="py-5 text-lg">
                        <x-icon name="check" class="size-6" /> Theek hai
                    </x-button>
                    <x-button variant="danger" name="condition" value="damaged" class="py-5 text-lg">
                        <x-icon name="damage" class="size-6" /> Damaged
                    </x-button>
                </div>

                @error('condition')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror

                <p class="text-center text-xs text-slate-500">
                    Theek hai adds 1 back to stock. Damaged goes to the Damage List and stock stays the same.
                </p>
            </form>
        </x-card>

        <x-button :href="route('returns.create')" variant="secondary" class="mt-4 w-full">Scan a different QR</x-button>
    @endif
</x-layouts.app>
