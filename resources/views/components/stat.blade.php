@props(['label', 'value', 'tone' => 'indigo', 'icon' => null])

@php
    $gradient = match ($tone) {
        'blue' => 'from-sky-500 to-blue-600 shadow-blue-500/25',
        'green' => 'from-emerald-500 to-teal-600 shadow-emerald-500/25',
        'red' => 'from-rose-500 to-red-600 shadow-rose-500/25',
        'amber' => 'from-amber-400 to-orange-500 shadow-orange-500/25',
        'violet' => 'from-violet-500 to-purple-600 shadow-violet-500/25',
        'pink' => 'from-fuchsia-500 to-pink-600 shadow-pink-500/25',
        default => 'from-indigo-500 to-violet-600 shadow-indigo-500/25',
    };
@endphp

<div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-2xl bg-linear-to-br p-2.5 sm:p-3.5 text-white shadow-lg '.$gradient]) }}>
    <span class="pointer-events-none absolute -top-6 -right-6 size-20 rounded-full bg-white/15"></span>
    <span class="pointer-events-none absolute -right-2 -bottom-8 size-16 rounded-full bg-white/10"></span>
    @if ($icon)
        <x-icon :name="$icon" class="relative hidden size-5 text-white/90 sm:block" />
    @endif
    <p class="relative truncate text-[11px] max-sm:tracking-tight sm:mt-1.5 sm:text-xs font-semibold text-white/85">{{ $label }}</p>
    <p class="relative text-2xl font-extrabold tabular-nums md:text-3xl">{{ $value }}</p>
</div>
