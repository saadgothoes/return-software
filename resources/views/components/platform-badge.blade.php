@props(['platform'])

@php
    [$box, $dot] = match ($platform) {
        \App\Enums\Platform::Daraz => ['bg-orange-50 text-orange-700 ring-orange-200', 'bg-orange-500'],
        \App\Enums\Platform::DigiDukaan => ['bg-emerald-50 text-emerald-700 ring-emerald-200', 'bg-emerald-500'],
        \App\Enums\Platform::Markaz => ['bg-violet-50 text-violet-700 ring-violet-200', 'bg-violet-500'],
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset '.$box]) }}>
    <span class="size-1.5 rounded-full {{ $dot }}"></span>{{ $platform->label() }}
</span>
