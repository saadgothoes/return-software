@props(['section'])

@php
    /* Screens that belong to one menu entry, so the main menu stays at five. */
    $tabs = match ($section) {
        'products' => ['products.index' => ['All products', 'products'], 'stock.create' => ['Add stock', 'plus']],
        'returns' => ['returns.create' => ['Scan', 'qr'], 'returns.index' => ['Return list', 'calendar'], 'damages.index' => ['Damaged', 'damage']],
        'dispatch' => ['dispatch.create' => ['New dispatch', 'dispatch'], 'scans.index' => ['History', 'history']],
    };
@endphp

<nav class="mb-5 flex gap-1 rounded-2xl bg-white/15 p-1 ring-1 ring-white/25 sm:w-fit" aria-label="{{ ucfirst($section) }} pages">
    @foreach ($tabs as $route => [$label, $icon])
        <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif
           class="flex min-h-10 grow items-center justify-center gap-1.5 rounded-xl px-2 text-sm font-semibold whitespace-nowrap text-white transition hover:bg-white/15 aria-[current=page]:bg-white aria-[current=page]:text-indigo-700 aria-[current=page]:shadow-md sm:px-5"><x-icon :name="$icon" class="size-4 max-[359px]:hidden" />{{ $label }}</a>
    @endforeach
</nav>
