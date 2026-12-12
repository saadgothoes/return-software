@props(['title' => null, 'padded' => true])

<section {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200 bg-white shadow-sm']) }}>
    @if ($title)
        <header class="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
            <h2 class="text-sm font-semibold text-slate-900">{{ $title }}</h2>
            @isset($action)
                <div class="text-sm">{{ $action }}</div>
            @endisset
        </header>
    @endif

    <div @class(['p-4' => $padded])>{{ $slot }}</div>
</section>
