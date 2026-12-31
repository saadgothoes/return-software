<x-layouts.app title="Return Scan">
    <x-page-header title="Return Scan" icon="return" :subtitle="now()->format('l, d M Y')">
        <x-slot:actions>
            <x-button variant="light" :href="route('returns.index')" class="px-4 py-2.5 text-sm"><x-icon name="calendar" class="size-4" /> Return List</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 grid grid-cols-3 gap-3">
        <x-stat label="Done today" :value="$todayCounts['total']" icon="check" tone="indigo" />
        <x-stat label="Good" :value="$todayCounts['good']" icon="return" tone="green" />
        <x-stat label="Damaged" :value="$todayCounts['damaged']" icon="damage" tone="red" />
    </div>

    @if ($qr === null)
        <x-card>
            <x-qr-scanner :url="route('returns.create')" :autostart="session('scan_next', false)" />

            <form method="GET" action="{{ route('returns.create') }}" class="mt-5">
                <div class="mb-4 flex items-center gap-3 text-xs font-semibold tracking-wide text-slate-400 uppercase">
                    <span class="h-px grow bg-slate-200"></span> or type it <span class="h-px grow bg-slate-200"></span>
                </div>
                <x-field label="QR ID" name="qr">
                    <div class="flex gap-2">
                        <x-input name="qr" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Type the QR ID" required />
                        <x-button variant="secondary" class="px-4">Next</x-button>
                    </div>
                </x-field>
            </form>
        </x-card>
    @elseif ($return)
        <x-alert type="error" title="This parcel was already returned">
            <span class="break-all font-mono font-semibold">{{ $qr }}</span> was returned on {{ $return->scanned_at->format('d M Y, h:i A') }}
            ({{ $return->return_condition->label() }}). A parcel can only be returned once.
        </x-alert>

        <x-button :href="route('returns.create')" class="mt-4 w-full py-4 text-lg"><x-icon name="camera" class="size-6" /> Scan next</x-button>
    @elseif ($products->isEmpty())
        <x-alert type="info">
            You need a product first. <a href="{{ route('products.create') }}" class="font-semibold underline">Add a product</a>.
        </x-alert>
    @else
        <section class="overflow-hidden rounded-3xl bg-white shadow-xl shadow-slate-900/5 ring-1 ring-slate-900/5">
            <div class="bg-linear-to-br from-slate-800 to-slate-950 px-5 py-5 text-white">
                <p class="text-xs font-semibold tracking-wide text-white/60 uppercase">Scanned ID</p>
                <p class="mt-1 font-mono text-xl font-extrabold break-all">{{ $qr }}</p>
            </div>

            <form method="POST" action="{{ route('returns.store') }}" class="space-y-4 p-5">
                @csrf
                <input type="hidden" name="qr_id" value="{{ $qr }}">

                @error('qr_id')
                    <x-alert type="error">{{ $message }}</x-alert>
                @enderror

                <x-field label="Product" name="product_id">
                    <x-select name="product_id" required>
                        <option value="">Select a product</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" data-label="{{ $product->name }}" data-hint="stock {{ $product->stock }}" @selected((string) old('product_id', $defaults['product_id'] ?? null) === (string) $product->id)>{{ $product->name }}</option>
                        @endforeach
                    </x-select>
                </x-field>

                @php
                    $platformChecked = [
                        'daraz' => 'peer-checked:bg-linear-to-br peer-checked:from-orange-400 peer-checked:to-orange-600 peer-checked:text-white peer-checked:shadow-orange-500/30 peer-checked:ring-orange-500',
                        'digidukaan' => 'peer-checked:bg-linear-to-br peer-checked:from-emerald-400 peer-checked:to-emerald-600 peer-checked:text-white peer-checked:shadow-emerald-500/30 peer-checked:ring-emerald-500',
                        'markaz' => 'peer-checked:bg-linear-to-br peer-checked:from-violet-500 peer-checked:to-purple-600 peer-checked:text-white peer-checked:shadow-violet-500/30 peer-checked:ring-violet-500',
                    ];
                @endphp
                <fieldset>
                    <legend class="mb-1.5 block text-sm font-semibold text-slate-700">Courier</legend>
                    <div class="grid grid-cols-3 gap-2.5">
                        @foreach ($platforms as $platform)
                            <label class="cursor-pointer">
                                <input type="radio" name="platform" value="{{ $platform->value }}" class="peer sr-only" required
                                       @checked(old('platform', $defaults['platform'] ?? null) === $platform->value)>
                                <span class="block rounded-2xl bg-slate-50 px-2 py-4 text-center text-sm font-bold text-slate-700 ring-1 ring-slate-200 transition peer-checked:shadow-lg peer-focus-visible:ring-4 {{ $platformChecked[$platform->value] }}">{{ $platform->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('platform')
                        <p class="mt-1.5 text-sm font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div class="grid grid-cols-2 gap-3">
                    <x-button variant="success" name="condition" value="good" class="flex-col py-6 text-lg">
                        <x-icon name="check" class="size-8" /> Good
                    </x-button>
                    <x-button variant="danger" name="condition" value="damaged" class="flex-col py-6 text-lg">
                        <x-icon name="damage" class="size-8" /> Damaged
                    </x-button>
                </div>

                @error('condition')
                    <p class="text-sm text-rose-600">{{ $message }}</p>
                @enderror

                <details class="group rounded-2xl bg-slate-50 px-4 py-3" @if ($errors->has('note') || old('note')) open @endif>
                    <summary class="cursor-pointer list-none text-sm font-semibold text-slate-600 [&::-webkit-details-marker]:hidden">+ Add a note (optional)</summary>
                    <div class="mt-3">
                        <x-field label="Note" name="note">
                            <x-textarea name="note" rows="2" maxlength="500" placeholder="e.g. box torn, screen cracked">{{ old('note') }}</x-textarea>
                        </x-field>
                    </div>
                </details>

                <p class="text-center text-xs text-slate-500">Good adds 1 back to stock. Damaged goes to the Damage List.</p>
            </form>
        </section>

        <x-button :href="route('returns.create')" variant="secondary" class="mt-4 w-full">Scan a different QR</x-button>
    @endif
</x-layouts.app>
