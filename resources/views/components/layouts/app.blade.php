@props(['title' => null])

@php
    $navigation = [
        ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard'],
        ['route' => 'dispatch.create', 'label' => 'Dispatch', 'icon' => 'dispatch'],
        ['route' => 'returns.create', 'label' => 'Return', 'icon' => 'return'],
        ['route' => 'stock.create', 'label' => 'Add Stock', 'icon' => 'stock'],
        ['route' => 'products.index', 'label' => 'Products', 'icon' => 'products', 'match' => 'products.*'],
    ];

    $secondary = [
        ['route' => 'damages.index', 'label' => 'Damage List', 'icon' => 'damage'],
        ['route' => 'scans.index', 'label' => 'Scan History', 'icon' => 'history'],
    ];
@endphp

<x-layouts.document :title="$title">
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur pt-[env(safe-area-inset-top)]">
        <div class="mx-auto flex h-14 max-w-5xl items-center gap-4 px-4">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-semibold text-slate-900">
                <img src="{{ asset('icons/icon-192.png') }}" alt="" class="size-8 rounded-lg">
                <span>{{ config('app.name') }}</span>
            </a>

            <nav class="ml-4 hidden items-center gap-1 md:flex" aria-label="Main">
                @foreach (array_merge($navigation, $secondary) as $item)
                    <a href="{{ route($item['route']) }}"
                       @class([
                           'rounded-lg px-3 py-2 text-sm font-medium',
                           'bg-brand-50 text-brand-700' => request()->routeIs($item['match'] ?? $item['route']),
                           'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs($item['match'] ?? $item['route']),
                       ])>{{ $item['label'] }}</a>
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-2">
                <button type="button" data-install class="hidden items-center gap-1.5 rounded-lg border border-brand-100 bg-brand-50 px-3 py-1.5 text-sm font-medium text-brand-700">
                    <x-icon name="download" class="size-4" /> Install app
                </button>

                <details class="relative">
                    <summary class="flex size-10 cursor-pointer list-none items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 [&::-webkit-details-marker]:hidden" aria-label="Menu">
                        <x-icon name="menu" />
                    </summary>
                    <div class="absolute right-0 mt-2 w-60 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg">
                        <p class="truncate px-3 py-2 text-xs text-slate-500">{{ auth()->user()->email }}</p>
                        @foreach ($secondary as $item)
                            <a href="{{ route($item['route']) }}" class="flex items-center gap-2 rounded-lg px-3 py-2.5 text-sm text-slate-700 hover:bg-slate-100 md:hidden">
                                <x-icon :name="$item['icon']" class="size-4" /> {{ $item['label'] }}
                            </a>
                        @endforeach
                        <p data-install-ios class="hidden px-3 py-2 text-xs text-slate-500">To install: tap Share, then "Add to Home Screen".</p>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2.5 text-sm text-slate-700 hover:bg-slate-100">
                                <x-icon name="logout" class="size-4" /> Log out
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        </div>
    </header>

    <main class="mx-auto w-full max-w-5xl px-4 py-5 pb-28 md:pb-10">
        @if (session('success'))
            <x-alert type="success" class="mb-4">{{ session('success') }}</x-alert>
        @endif

        @if (session('error'))
            <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert>
        @endif

        {{ $slot }}
    </main>

    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 backdrop-blur pb-[env(safe-area-inset-bottom)] md:hidden" aria-label="Main">
        <div class="grid grid-cols-5">
            @foreach ($navigation as $item)
                @php($active = request()->routeIs($item['match'] ?? $item['route']))
                <a href="{{ route($item['route']) }}"
                   @if ($active) aria-current="page" @endif
                   @class([
                       'flex flex-col items-center gap-0.5 py-2 text-[11px] font-medium',
                       'text-brand-600' => $active,
                       'text-slate-500' => ! $active,
                   ])>
                    <x-icon :name="$item['icon']" class="size-6" />
                    {{ $item['label'] }}
                </a>
            @endforeach
        </div>
    </nav>
</x-layouts.document>
