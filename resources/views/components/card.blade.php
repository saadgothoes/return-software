@props(['title' => null, 'icon' => null, 'tone' => 'indigo', 'padded' => true])

@php
    $bubble = match ($tone) {
        'blue' => 'bg-sky-100 text-sky-600',
        'green' => 'bg-emerald-100 text-emerald-600',
        'red' => 'bg-rose-100 text-rose-600',
        'amber' => 'bg-amber-100 text-amber-600',
        'violet' => 'bg-violet-100 text-violet-600',
        'slate' => 'bg-slate-100 text-slate-600',
        default => 'bg-indigo-100 text-indigo-600',
    };
@endphp

<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-3xl bg-white shadow-xl shadow-slate-900/5 ring-1 ring-slate-900/5']) }}>
    @if ($title)
        <header class="flex items-center justify-between gap-3 px-5 pt-5 pb-3">
            <div class="flex min-w-0 items-center gap-2.5">
                @if ($icon)
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl {{ $bubble }}">
                        <x-icon :name="$icon" class="size-[18px]" />
                    </span>
                @endif
                <h2 class="truncate text-[15px] font-bold text-slate-900">{{ $title }}</h2>
            </div>
            @isset($action)
                <div class="shrink-0 text-sm">{{ $action }}</div>
            @endisset
        </header>
    @endif

    <div @class(['px-5 pb-5' => $padded && $title, 'p-5' => $padded && ! $title])>{{ $slot }}</div>
</section>
