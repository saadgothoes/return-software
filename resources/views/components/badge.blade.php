@props(['tone' => 'slate'])

@php
    $classes = match ($tone) {
        'blue' => 'bg-sky-100 text-sky-800',
        'green' => 'bg-emerald-100 text-emerald-800',
        'red' => 'bg-red-100 text-red-800',
        'amber' => 'bg-amber-100 text-amber-800',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium '.$classes]) }}>{{ $slot }}</span>
