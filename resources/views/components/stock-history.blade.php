@props(['additions', 'empty'])

@if ($additions->isEmpty())
    <p class="px-5 py-8 text-center text-sm text-slate-500">{{ $empty }}</p>
@else
    <ul class="divide-y divide-slate-100">
        @foreach ($additions as $addition)
            <li class="flex items-center gap-3 px-5 py-3.5">
                <span class="hidden size-10 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-amber-400 to-orange-500 text-white sm:flex"><x-icon name="stock" class="size-5" /></span>
                <div class="min-w-0 grow">
                    <p class="truncate font-semibold">{{ $addition->product->name }}</p>
                    <p class="text-xs text-slate-500">{{ $addition->created_at->format('d M Y, h:i A') }}@if ($addition->note) · {{ $addition->note }}@endif</p>
                </div>
                <span @class(['rounded-xl px-3 py-1 text-sm font-extrabold whitespace-nowrap tabular-nums', 'bg-rose-100 text-rose-700' => $addition->isRemoval(), 'bg-emerald-100 text-emerald-700' => ! $addition->isRemoval()])>{{ $addition->isRemoval() ? '−' : '+' }}{{ number_format(abs($addition->quantity)) }}</span>
                @unless ($addition->isRemoval())
                    <x-button variant="secondary" :href="route('stock.edit', $addition)" class="shrink-0 px-3 py-2 text-sm"><x-icon name="edit" class="size-4" /> Edit</x-button>
                @endunless
            </li>
        @endforeach
    </ul>
@endif
