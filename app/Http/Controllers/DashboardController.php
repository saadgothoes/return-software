<?php

namespace App\Http\Controllers;

use App\Http\Requests\DateRangeRequest;
use App\Models\Product;
use App\Services\DashboardReport;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * The date filter drives the platform table and the recent scans. Today and
     * this month are always shown, and default the filter to the month so far.
     */
    public function __invoke(DateRangeRequest $request, DashboardReport $report): View
    {
        $today = CarbonImmutable::today();
        $to = $request->to() ?? $today->endOfDay();
        $from = $request->from() ?? $to->startOfMonth();
        $lastMonth = $today->subMonthNoOverflow();

        $products = Product::query()->orderBy('name')->get();
        $platforms = $report->byPlatform($from, $to);

        return view('dashboard', [
            'products' => $products,
            'productCount' => $products->count(),
            'unitsInStock' => $products->sum('stock'),
            'lowStock' => $products->filter(fn (Product $product) => $product->isLowOnStock())->sortBy('stock')->values(),
            'today' => $report->totals($today->startOfDay(), $today->endOfDay()),
            'month' => $report->totals($today->startOfMonth(), $today->endOfMonth()),
            'from' => $from,
            'to' => $to,
            'rangeLabel' => $from->isSameDay($to)
                ? $from->format('d M Y')
                : $from->format('d M Y').' – '.$to->format('d M Y'),
            'platforms' => $platforms,
            'range' => $report->sum($platforms),
            'recentScans' => $report->recentScans($from, $to),
            'presets' => [
                ['label' => 'Today', 'from' => $today->toDateString(), 'to' => $today->toDateString()],
                ['label' => 'Last 7 days', 'from' => $today->subDays(6)->toDateString(), 'to' => $today->toDateString()],
                ['label' => 'This month', 'from' => $today->startOfMonth()->toDateString(), 'to' => $today->toDateString()],
                ['label' => 'Last month', 'from' => $lastMonth->startOfMonth()->toDateString(), 'to' => $lastMonth->endOfMonth()->toDateString()],
            ],
        ]);
    }
}
