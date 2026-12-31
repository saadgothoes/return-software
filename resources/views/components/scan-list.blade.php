@props(['scans', 'empty' => 'No scans found.'])

@if ($scans->isEmpty())
    <div class="flex flex-col items-center gap-2 px-5 py-10 text-center">
        <span class="flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><x-icon name="qr" class="size-6" /></span>
        <p class="text-sm text-slate-500">{{ $empty }}</p>
    </div>
@else
    <ul class="divide-y divide-slate-100">
        @foreach ($scans as $scan)
            @php
                [$bubble, $icon] = match (true) {
                    $scan->type === \App\Enums\ScanType::Dispatch => ['from-sky-500 to-blue-600', 'dispatch'],
                    $scan->return_condition === \App\Enums\ReturnCondition::Damaged => ['from-rose-500 to-red-600', 'damage'],
                    default => ['from-emerald-500 to-teal-600', 'return'],
                };
            @endphp
            <li class="flex items-start gap-3.5 px-5 py-4 transition hover:bg-slate-50/70">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-linear-to-br text-white shadow-md {{ $bubble }}">
                    <x-icon :name="$icon" class="size-5" />
                </span>
                <div class="min-w-0 grow">
                    <div class="flex items-start justify-between gap-3">
                        @if ($scan->qr_id === null)
                            <p class="text-sm font-bold text-slate-900">{{ $scan->quantity }} {{ \Illuminate\Support\Str::plural('parcel', $scan->quantity) }}</p>
                        @else
                            <p class="break-all font-mono text-sm font-bold text-slate-900">{{ $scan->qr_id }}</p>
                        @endif
                        <time datetime="{{ $scan->scanned_at->toIso8601String() }}" class="shrink-0 pt-0.5 text-xs text-slate-400">{{ $scan->scanned_at->format('d M Y, h:i A') }}</time>
                    </div>
                    <p class="mt-0.5 truncate text-sm text-slate-600">{{ $scan->product->name }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                        <x-scan-badge :scan="$scan" />
                        <x-platform-badge :platform="$scan->platform" />
                    </div>
                    @if ($scan->note)
                        <p class="mt-2 rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-600">Note: {{ $scan->note }}</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
@endif
