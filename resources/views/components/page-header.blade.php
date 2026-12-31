@props(['title', 'subtitle' => null, 'icon' => null])

<div class="mb-4 flex items-center justify-between gap-3 text-white md:mb-6">
    <div class="flex min-w-0 items-center gap-3.5">
        @if ($icon)
            <span class="hidden size-12 shrink-0 items-center sm:flex justify-center rounded-2xl bg-white/15 ring-1 ring-white/30 backdrop-blur">
                <x-icon :name="$icon" class="size-6" />
            </span>
        @endif
        <div class="min-w-0">
            <h1 class="truncate text-2xl font-extrabold tracking-tight md:text-3xl">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-0.5 line-clamp-2 text-sm text-white/80">{{ $subtitle }}</p>
            @endif
        </div>
    </div>

    @isset($actions)
        <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
