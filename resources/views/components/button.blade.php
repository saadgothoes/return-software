@props(['variant' => 'primary', 'href' => null, 'type' => 'submit'])

@php
    $classes = 'inline-flex items-center justify-center gap-2 rounded-2xl px-5 py-3 text-base font-semibold transition duration-150 active:scale-[0.98] focus:outline-none focus-visible:ring-4 disabled:pointer-events-none disabled:opacity-60 '.match ($variant) {
        'primary' => 'bg-linear-to-r from-indigo-600 to-violet-600 text-white shadow-lg shadow-indigo-500/30 hover:from-indigo-500 hover:to-violet-500 focus-visible:ring-indigo-500/30',
        'success' => 'bg-linear-to-br from-emerald-500 to-teal-600 text-white shadow-lg shadow-emerald-500/30 hover:from-emerald-400 hover:to-teal-500 focus-visible:ring-emerald-500/30',
        'danger' => 'bg-linear-to-br from-rose-500 to-red-600 text-white shadow-lg shadow-rose-500/30 hover:from-rose-400 hover:to-red-500 focus-visible:ring-rose-500/30',
        'light' => 'bg-white text-indigo-700 shadow-lg shadow-indigo-900/20 hover:bg-indigo-50 focus-visible:ring-white/40',
        'secondary' => 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50 hover:ring-slate-300 focus-visible:ring-slate-300',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
