@props(['scans', 'empty' => 'No scans found.'])

@if ($scans->isEmpty())
    <p class="px-4 py-8 text-center text-sm text-slate-500">{{ $empty }}</p>
@else
    <ul class="divide-y divide-slate-100">
        @foreach ($scans as $scan)
            <li class="flex flex-col gap-1.5 px-4 py-3 sm:flex-row sm:items-center sm:gap-4">
                <div class="flex items-center justify-between gap-2 sm:w-44 sm:shrink-0 sm:flex-col sm:items-start sm:gap-1">
                    <x-scan-badge :scan="$scan" />
                    <time datetime="{{ $scan->scanned_at->toIso8601String() }}" class="text-xs text-slate-500">{{ $scan->scanned_at->format('d M Y, h:i A') }}</time>
                </div>
                <div class="min-w-0 grow">
                    <p class="break-all font-mono text-sm font-medium text-slate-900">{{ $scan->qr_id }}</p>
                    <p class="text-sm text-slate-600">{{ $scan->product->name }} · {{ $scan->platform->label() }}</p>
                    @if ($scan->note)
                        <p class="mt-0.5 text-xs text-slate-500">Note: {{ $scan->note }}</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
@endif
