<?php

namespace App\Http\Controllers;

use App\Enums\Platform;
use App\Enums\ReturnCondition;
use App\Http\Requests\ReturnListRequest;
use App\Http\Requests\ReturnRequest;
use App\Models\Product;
use App\Models\Scan;
use App\Services\InventoryService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReturnController extends Controller
{
    /**
     * Without a `qr` the page offers the scanner; with one it asks which product and
     * platform the parcel is from, or says it was already returned.
     */
    public function create(Request $request, InventoryService $inventory): View
    {
        $qr = $request->string('qr')->trim()->toString() ?: null;

        return view('returns.create', [
            'qr' => $qr,
            'return' => $qr ? $inventory->returnFor($qr) : null,
            'todayCounts' => $this->todayCounts(),
            'products' => Product::query()->orderBy('name')->get(),
            'platforms' => Platform::cases(),
            'defaults' => $request->session()->get('return_defaults', []),
        ]);
    }

    /**
     * The returns of one month (or one day of it), with a calendar of daily counts.
     */
    public function index(ReturnListRequest $request): View
    {
        $month = $request->month();
        $day = $request->day();
        $platform = $request->platform();

        $returns = fn (CarbonImmutable $from, CarbonImmutable $to): Builder => Scan::query()
            ->returns()
            ->scannedBetween($from, $to)
            ->when($platform, fn (Builder $query) => $query->where('platform', $platform));

        $from = $day?->startOfDay() ?? $month;
        $to = $day?->endOfDay() ?? $month->endOfMonth();

        return view('returns.index', [
            'month' => $month,
            'day' => $day,
            'from' => $from,
            'to' => $to,
            'platform' => $platform,
            'platforms' => Platform::cases(),
            'dailyCounts' => $returns($month, $month->endOfMonth())
                ->toBase()
                ->selectRaw('date(scanned_at) as day, count(*) as total')
                ->groupBy('day')
                ->pluck('total', 'day'),
            'courierCounts' => $returns($from, $to)
                ->toBase()
                ->selectRaw('platform, count(*) as total')
                ->groupBy('platform')
                ->pluck('total', 'platform'),
            'returns' => $returns($from, $to)->with('product')->latest('scanned_at')->latest('id')->paginate(30)->withQueryString(),
        ]);
    }

    public function store(ReturnRequest $request, InventoryService $inventory): RedirectResponse
    {
        $condition = $request->enum('condition', ReturnCondition::class);

        $product = Product::findOrFail($request->integer('product_id'));
        $platform = $request->enum('platform', Platform::class);

        $scan = $inventory->registerReturn($request->validated('qr_id'), $product, $platform, $condition, $request->validated('note'));
        $scan->load('product');

        $request->session()->put('return_defaults', [
            'product_id' => $product->id,
            'platform' => $platform->value,
        ]);

        $message = $condition === ReturnCondition::Good
            ? "Returned {$scan->qr_id}: {$scan->product->name} is back in stock ({$scan->product->stock} now)."
            : "Returned {$scan->qr_id}: {$scan->product->name} was added to the Damage List. Stock was not changed.";

        return redirect()
            ->route('returns.create')
            ->with('success', $message)
            ->with('scan_next', true);
    }

    /**
     * How many returns were scanned today, split by condition.
     *
     * @return array{total: int, good: int, damaged: int}
     */
    private function todayCounts(): array
    {
        $today = CarbonImmutable::today();

        $counts = Scan::query()
            ->returns()
            ->scannedBetween($today->startOfDay(), $today->endOfDay())
            ->toBase()
            ->selectRaw('return_condition, count(*) as total')
            ->groupBy('return_condition')
            ->pluck('total', 'return_condition');

        $good = (int) ($counts[ReturnCondition::Good->value] ?? 0);
        $damaged = (int) ($counts[ReturnCondition::Damaged->value] ?? 0);

        return ['total' => $good + $damaged, 'good' => $good, 'damaged' => $damaged];
    }
}
