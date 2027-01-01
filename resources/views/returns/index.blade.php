<x-layouts.app title="Return List">
    <x-page-header title="Return List" icon="history" :subtitle="$day ? $day->format('l, d M Y') : $month->format('F Y')">
        <x-slot:actions>
            <x-export-button :href="route('scans.export', array_filter(['type' => 'return', 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'platform' => $platform?->value]))" />
        </x-slot:actions>
    </x-page-header>

    <x-section-tabs section="returns" />

    @php
        $keep = array_filter(['platform' => $platform?->value]);
    @endphp

    <x-card class="mb-5">
        <div class="mb-3 flex items-center justify-between gap-2">
            <a href="{{ route('returns.index', [...$keep, 'month' => $month->subMonth()->format('Y-m')]) }}" class="rounded-xl bg-slate-100 px-4 py-2 font-bold text-slate-700 hover:bg-slate-200" aria-label="Previous month">&lsaquo;</a>
            <a href="{{ route('returns.index', [...$keep, 'month' => $month->format('Y-m')]) }}" class="text-base font-extrabold text-slate-900">{{ $month->format('F Y') }}</a>
            <a href="{{ route('returns.index', [...$keep, 'month' => $month->addMonth()->format('Y-m')]) }}" class="rounded-xl bg-slate-100 px-4 py-2 font-bold text-slate-700 hover:bg-slate-200" aria-label="Next month">&rsaquo;</a>
        </div>

        <div class="grid grid-cols-7 gap-1 text-center">
            @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $name)
                <p class="py-1 text-[11px] font-bold text-slate-400 uppercase">{{ $name }}</p>
            @endforeach

            @for ($blank = 1; $blank < $month->dayOfWeekIso; $blank++)
                <span></span>
            @endfor

            @for ($number = 1; $number <= $month->daysInMonth; $number++)
                @php
                    $date = $month->setDay($number);
                    $count = (int) ($dailyCounts[$date->toDateString()] ?? 0);
                    $picked = $day?->isSameDay($date) ?? false;
                @endphp
                <a href="{{ route('returns.index', [...$keep, ...($picked ? ['month' => $month->format('Y-m')] : ['date' => $date->toDateString()])]) }}"
                   aria-label="{{ $date->format('d F') }}: {{ $count }} returns" @if ($picked) aria-current="date" @endif
                   @class([
                       'flex min-h-12 flex-col items-center justify-center rounded-xl text-sm font-semibold transition',
                       'bg-indigo-600 text-white shadow-md shadow-indigo-500/30' => $picked,
                       'bg-emerald-50 text-emerald-900 ring-1 ring-emerald-200' => ! $picked && $count > 0,
                       'text-slate-600 hover:bg-slate-100' => ! $picked && $count === 0,
                       'ring-2 ring-indigo-400' => ! $picked && $date->isToday(),
                   ])>
                    {{ $number }}
                    @if ($count > 0)
                        <span @class(['text-[11px] leading-none font-extrabold', 'text-white' => $picked, 'text-emerald-600' => ! $picked])>{{ $count }}</span>
                    @endif
                </a>
            @endfor
        </div>
        <p class="mt-3 text-center text-xs text-slate-500">Tap a date to see only that day. Tap it again for the whole month.</p>
    </x-card>

    @php
        $chip = 'shrink-0 rounded-full px-3.5 py-2 text-sm font-semibold whitespace-nowrap transition';
        $period = $day ? ['date' => $day->toDateString()] : ['month' => $month->format('Y-m')];
    @endphp
    <div class="mb-5 flex gap-2 overflow-x-auto pb-1">
        <a href="{{ route('returns.index', $period) }}" @class([$chip, 'bg-slate-900 text-white' => ! $platform, 'bg-white text-slate-600 ring-1 ring-slate-200' => $platform])>All couriers</a>
        @foreach ($platforms as $courier)
            <a href="{{ route('returns.index', [...$period, 'platform' => $courier->value]) }}" @class([$chip, 'bg-slate-900 text-white' => $platform === $courier, 'bg-white text-slate-600 ring-1 ring-slate-200' => $platform !== $courier])>
                {{ $courier->label() }}@if (! $platform || $platform === $courier) · {{ $courierCounts[$courier->value] ?? 0 }}@endif
            </a>
        @endforeach
    </div>

    <x-card :title="$returns->total().' returned '.\Illuminate\Support\Str::plural('parcel', $returns->total())" icon="return" tone="green" :padded="false">
        <x-scan-list :scans="$returns" empty="No returns in this period." />
    </x-card>

    <div class="mt-4">{{ $returns->links() }}</div>
</x-layouts.app>
