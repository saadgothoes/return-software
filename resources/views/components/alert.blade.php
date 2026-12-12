@props(['type' => 'info', 'title' => null])

@php
    $classes = match ($type) {
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
        'error' => 'border-red-200 bg-red-50 text-red-900',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-900',
        default => 'border-sky-200 bg-sky-50 text-sky-900',
    };
@endphp

<div role="{{ $type === 'error' ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => 'flex gap-3 rounded-xl border px-4 py-3 text-sm '.$classes]) }}>
    <x-icon :name="$type === 'success' ? 'check' : 'alert'" class="mt-0.5 size-5" />
    <div class="min-w-0">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div class="break-words">{{ $slot }}</div>
    </div>
</div>
