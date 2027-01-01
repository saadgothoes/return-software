@props(['href', 'label' => 'Export'])

<a href="{{ $href }}" data-no-progress {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-2xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/30 backdrop-blur transition hover:bg-white/25 active:scale-[0.98]']) }}
   title="Download a CSV file for Excel or Google Sheets">
    <x-icon name="download" class="size-4" /> <span class="sr-only sm:not-sr-only">{{ $label }}</span>
</a>
