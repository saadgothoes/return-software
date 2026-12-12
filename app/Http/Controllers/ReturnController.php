<?php

namespace App\Http\Controllers;

use App\Enums\ReturnCondition;
use App\Http\Requests\ReturnRequest;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReturnController extends Controller
{
    /**
     * Without a `qr` the page offers the scanner; with one it shows the parcel found
     * for that QR, or the reason it cannot be returned.
     */
    public function create(Request $request, InventoryService $inventory): View
    {
        $qr = $request->string('qr')->trim()->toString() ?: null;

        return view('returns.create', [
            'qr' => $qr,
            'dispatch' => $qr ? $inventory->dispatchFor($qr) : null,
            'return' => $qr ? $inventory->returnFor($qr) : null,
        ]);
    }

    public function store(ReturnRequest $request, InventoryService $inventory): RedirectResponse
    {
        $condition = $request->enum('condition', ReturnCondition::class);

        $scan = $inventory->registerReturn($request->validated('qr_id'), $condition, $request->validated('note'));
        $scan->load('product');

        $message = $condition === ReturnCondition::Good
            ? "Returned {$scan->qr_id}: {$scan->product->name} is back in stock ({$scan->product->stock} now)."
            : "Returned {$scan->qr_id}: {$scan->product->name} was added to the Damage List. Stock was not changed.";

        return redirect()
            ->route('returns.create')
            ->with('success', $message)
            ->with('scan_next', true);
    }
}
