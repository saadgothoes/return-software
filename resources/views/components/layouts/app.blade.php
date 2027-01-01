@props(['title' => null])

@php
    /* Five destinations, the same on desktop and mobile. Everything else sits in <x-section-tabs>. */
    $navigation = [
        ['route' => 'dashboard', 'label' => 'Dashboard', 'short' => 'Home', 'icon' => 'dashboard', 'match' => ['dashboard']],
        ['route' => 'products.index', 'label' => 'Products', 'icon' => 'products', 'match' => ['products.*', 'stock.*']],
        ['route' => 'returns.create', 'label' => 'Return', 'icon' => 'qr', 'match' => ['returns.*', 'damages.*']],
        ['route' => 'dispatch.create', 'label' => 'Dispatch', 'icon' => 'dispatch', 'match' => ['dispatch.*', 'scans.*']],
        ['route' => 'compare.create', 'label' => 'Compare', 'icon' => 'compare', 'match' => ['compare.*']],
    ];

    $account = array_filter([
        auth()->user()->can('admin') ? ['route' => 'users.index', 'label' => 'Users', 'icon' => 'users'] : null,
        ['route' => 'account.edit', 'label' => 'My Account', 'icon' => 'user'],
    ]);
@endphp

<x-layouts.document :title="$title">
    <div class="relative min-h-screen">
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-60 overflow-hidden rounded-b-[2.5rem] bg-linear-to-r from-indigo-600 via-violet-600 to-fuchsia-500 md:h-72">
        </div>

        <header class="sticky top-0 z-30 bg-linear-to-r from-indigo-600 via-violet-600 to-fuchsia-500 pt-[env(safe-area-inset-top)] text-white">
            <div class="mx-auto flex h-16 max-w-6xl items-center gap-3 px-4">
                <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2.5 font-bold whitespace-nowrap">
                    <img src="{{ asset('icons/icon-192.png') }}" alt="" class="size-9 rounded-xl ring-2 ring-white/30">
                    <span class="truncate text-lg tracking-tight">{{ config('app.name') }}</span>
                </a>

                <nav class="mx-auto hidden items-center gap-1 rounded-2xl bg-white/10 p-1 ring-1 ring-white/15 lg:flex" aria-label="Main">
                    @foreach ($navigation as $item)
                        @php
                            $active = request()->routeIs($item['match']);
                        @endphp
                        <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                           @class([
                               'flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold whitespace-nowrap transition',
                               'bg-white text-indigo-700 shadow-md' => $active,
                               'text-white hover:bg-white/15' => ! $active,
                           ])><x-icon :name="$item['icon']" class="size-4" />{{ $item['label'] }}</a>
                    @endforeach
                </nav>

                <div class="ml-auto flex shrink-0 items-center gap-2 lg:ml-0">
                    <button type="button" data-install hidden class="inline-flex items-center gap-1.5 rounded-xl bg-white/15 px-3 py-2 text-sm font-semibold ring-1 ring-white/30 hover:bg-white/25">
                        <x-icon name="download" class="size-4" /> <span class="max-[389px]:sr-only">Install</span>
                    </button>

                    <details data-menu class="relative">
                        <summary class="flex size-11 cursor-pointer list-none items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25 hover:bg-white/25 [&::-webkit-details-marker]:hidden" aria-label="Account menu">
                            <span class="font-bold">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        </summary>
                        <div class="absolute right-0 mt-3 w-72 rounded-3xl bg-white p-2 text-slate-700 shadow-2xl ring-1 ring-slate-900/10">
                            <p class="truncate px-3 pt-2 font-bold text-slate-900">{{ auth()->user()->name }}</p>
                            <p class="truncate px-3 pb-2 text-xs text-slate-500">Login ID: {{ auth()->user()->email }}</p>
                            @foreach ($account as $item)
                                @php
                                    $active = request()->routeIs($item['route']);
                                @endphp
                                <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                                   @class([
                                       'flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold',
                                       'bg-indigo-50 text-indigo-700' => $active,
                                       'hover:bg-slate-50' => ! $active,
                                   ])>
                                    <span class="flex size-8 items-center justify-center rounded-xl bg-slate-100 text-slate-600"><x-icon :name="$item['icon']" class="size-4" /></span>
                                    {{ $item['label'] }}
                                </a>
                            @endforeach
                            <p data-install-ios hidden class="px-3 py-2 text-xs text-slate-500">To install: tap Share, then "Add to Home Screen".</p>
                            <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-slate-100 pt-1">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold text-rose-600 hover:bg-rose-50">
                                    <span class="flex size-8 items-center justify-center rounded-xl bg-rose-100"><x-icon name="logout" class="size-4" /></span>
                                    Log out
                                </button>
                            </form>
                        </div>
                    </details>
                </div>
            </div>
        </header>

        @foreach (['success', 'error'] as $type)
            @if (session($type))
                <div data-toast @if ($type === 'success') data-autoclose @endif class="fixed inset-x-3 top-[calc(env(safe-area-inset-top)+4.75rem)] z-40 mx-auto max-w-md animate-toast-in">
                    <x-alert :type="$type" dismissible class="shadow-2xl shadow-slate-900/20">{{ session($type) }}</x-alert>
                </div>
            @endif
        @endforeach

        <main class="relative mx-auto w-full max-w-6xl px-4 pt-5 pb-32 lg:pb-12">
            {{ $slot }}
        </main>

        <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 items-end rounded-t-3xl border-t border-slate-200 bg-white/95 px-1 pt-1.5 pb-[calc(env(safe-area-inset-bottom)+0.375rem)] shadow-[0_-8px_30px_rgba(30,27,75,0.12)] backdrop-blur-xl select-none lg:hidden" aria-label="Tabs">
            @foreach ($navigation as $item)
                @php
                    $active = request()->routeIs($item['match']);
                    $main = $item['route'] === 'returns.create';
                @endphp
                <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                   @class([
                       'flex flex-col items-center gap-1 rounded-2xl py-1 text-xs font-bold transition active:scale-95',
                       'text-indigo-700' => $active,
                       'text-slate-600' => ! $active,
                   ])>
                    <span @class([
                        'flex items-center justify-center transition',
                        '-mt-7 size-14 rounded-full bg-linear-to-br from-indigo-600 to-fuchsia-500 text-white shadow-lg shadow-indigo-500/40 ring-4 ring-white' => $main,
                        'h-8 w-14 rounded-full' => ! $main,
                        'bg-indigo-100' => $active && ! $main,
                    ])>
                        <x-icon :name="$item['icon']" :class="$main ? 'size-7' : 'size-5'" />
                    </span>
                    {{ $item['short'] ?? $item['label'] }}
                </a>
            @endforeach
        </nav>
    </div>
</x-layouts.document>
