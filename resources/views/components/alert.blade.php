@props(['type' => 'info', 'title' => null, 'dismissible' => false])

@php
    [$box, $bubble, $icon] = match ($type) {
        'success' => ['bg-emerald-50 text-emerald-900 ring-emerald-200', 'bg-emerald-500', 'check'],
        'error' => ['bg-rose-50 text-rose-900 ring-rose-200', 'bg-rose-500', 'alert'],
        'warning' => ['bg-amber-50 text-amber-900 ring-amber-200', 'bg-amber-500', 'bell'],
        default => ['bg-sky-50 text-sky-900 ring-sky-200', 'bg-sky-500', 'alert'],
    };
@endphp

<div role="{{ $type === 'error' ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-2xl p-4 text-sm ring-1 '.$box]) }}>
    <span class="flex size-8 shrink-0 items-center justify-center rounded-xl text-white shadow-sm {{ $bubble }}">
        <x-icon :name="$icon" class="size-[18px]" />
    </span>
    <div class="min-w-0 grow pt-1">
        @if ($title)
            <p class="mb-0.5 font-bold">{{ $title }}</p>
        @endif
        <div class="break-words leading-relaxed">{{ $slot }}</div>
    </div>
    @if ($dismissible)
        <button type="button" data-dismiss class="-m-1 rounded-lg p-1.5 opacity-60 hover:bg-black/5 hover:opacity-100" aria-label="Close">
            <x-icon name="x" class="size-4" />
        </button>
    @endif
</div>
