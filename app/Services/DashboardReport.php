<?php

namespace App\Services;

use App\Enums\Platform;
use App\Models\Scan;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Counts for the dashboard. "Return" includes damaged returns; "damaged" is the subset.
 */
class DashboardReport
{
    private const COUNTS = "
        coalesce(sum(case when type = 'dispatch' then quantity else 0 end), 0) as dispatches,
        coalesce(sum(case when type = 'return' then quantity else 0 end), 0) as returns,
        coalesce(sum(case when return_condition = 'damaged' then quantity else 0 end), 0) as damaged
    ";

    /**
     * @return array{dispatches: int, returns: int, damaged: int}
     */
    public function totals(CarbonInterface $from, CarbonInterface $to): array
    {
        $row = Scan::query()
            ->scannedBetween($from, $to)
            ->toBase()
            ->selectRaw(self::COUNTS)
            ->first();

        return [
            'dispatches' => (int) $row->dispatches,
            'returns' => (int) $row->returns,
            'damaged' => (int) $row->damaged,
        ];
    }

    /**
     * One row per platform, including platforms with no activity.
     *
     * @return Collection<int, array{platform: Platform, dispatches: int, returns: int, damaged: int}>
     */
    public function byPlatform(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $rows = Scan::query()
            ->scannedBetween($from, $to)
            ->toBase()
            ->selectRaw('platform, '.self::COUNTS)
            ->groupBy('platform')
            ->get()
            ->keyBy('platform');

        return collect(Platform::cases())->map(fn (Platform $platform): array => [
            'platform' => $platform,
            'dispatches' => (int) ($rows->get($platform->value)->dispatches ?? 0),
            'returns' => (int) ($rows->get($platform->value)->returns ?? 0),
            'damaged' => (int) ($rows->get($platform->value)->damaged ?? 0),
        ]);
    }

    /**
     * @param  Collection<int, array{platform: Platform, dispatches: int, returns: int, damaged: int}>  $platformRows
     * @return array{dispatches: int, returns: int, damaged: int}
     */
    public function sum(Collection $platformRows): array
    {
        return [
            'dispatches' => $platformRows->sum('dispatches'),
            'returns' => $platformRows->sum('returns'),
            'damaged' => $platformRows->sum('damaged'),
        ];
    }

    /**
     * @return Collection<int, Scan>
     */
    public function recentScans(CarbonInterface $from, CarbonInterface $to, int $limit = 15): Collection
    {
        return Scan::query()
            ->with('product')
            ->scannedBetween($from, $to)
            ->latest('scanned_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}
