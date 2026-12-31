@props(['tone' => 'slate'])

@php
    $classes = match ($tone) {
        'blue' => 'bg-sky-100 text-sky-700 ring-sky-200',
        'green' => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
        'red' => 'bg-rose-100 text-rose-700 ring-rose-200',
        'amber' => 'bg-amber-100 text-amber-800 ring-amber-200',
        'violet' => 'bg-violet-100 text-violet-700 ring-violet-200',
        default => 'bg-slate-100 text-slate-700 ring-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset '.$classes]) }}>{{ $slot }}</span>
