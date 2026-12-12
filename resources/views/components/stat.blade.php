@props(['label', 'value', 'tone' => 'slate'])

@php
    $valueClass = match ($tone) {
        'blue' => 'text-sky-700',
        'green' => 'text-emerald-700',
        'red' => 'text-red-700',
        'amber' => 'text-amber-700',
        default => 'text-slate-900',
    };
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl bg-slate-50 px-3 py-3']) }}>
    <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
    <p class="mt-1 text-2xl font-semibold tabular-nums {{ $valueClass }}">{{ $value }}</p>
</div>
