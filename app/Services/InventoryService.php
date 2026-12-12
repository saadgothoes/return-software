<?php

namespace App\Services;

use App\Enums\Platform;
use App\Enums\ReturnCondition;
use App\Enums\ScanType;
use App\Models\Product;
use App\Models\Scan;
use App\Models\StockAddition;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only place where stock changes. Every method runs in one transaction, so a
 * failed rule leaves both the stock and the scan log untouched.
 */
class InventoryService
{
    public function dispatchFor(string $qrId): ?Scan
    {
        return Scan::query()->dispatches()->where('qr_id', $qrId)->with('product')->first();
    }

    public function returnFor(string $qrId): ?Scan
    {
        return Scan::query()->returns()->where('qr_id', $qrId)->with('product')->first();
    }

    /**
     * Put units into stock.
     */
    public function addStock(Product $product, int $quantity, ?string $note = null): StockAddition
    {
        return DB::transaction(function () use ($product, $quantity, $note): StockAddition {
            $addition = $product->stockAdditions()->create([
                'quantity' => $quantity,
                'note' => $note,
            ]);

            $product->increment('stock', $quantity);

            return $addition;
        });
    }

    /**
     * Send one parcel out: records the scan and takes 1 from stock.
     *
     * @throws ValidationException when the QR was already dispatched or the product has no stock
     */
    public function dispatch(string $qrId, Product $product, Platform $platform): Scan
    {
        try {
            return DB::transaction(function () use ($qrId, $product, $platform): Scan {
                if ($existing = $this->dispatchFor($qrId)) {
                    throw $this->alreadyDispatched($existing);
                }

                $decremented = Product::query()
                    ->whereKey($product->getKey())
                    ->where('stock', '>', 0)
                    ->decrement('stock');

                if ($decremented === 0) {
                    throw ValidationException::withMessages([
                        'product_id' => "{$product->name} is out of stock, so it cannot be dispatched.",
                    ]);
                }

                return Scan::create([
                    'qr_id' => $qrId,
                    'type' => ScanType::Dispatch,
                    'product_id' => $product->getKey(),
                    'platform' => $platform,
                    'scanned_at' => now(),
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['qr_id' => 'This QR was already dispatched.']);
        }
    }

    /**
     * Take one parcel back. Good returns go back into stock; damaged ones do not.
     * The product and platform come from the original dispatch.
     *
     * @throws ValidationException when the QR was never dispatched or was already returned
     */
    public function registerReturn(string $qrId, ReturnCondition $condition, ?string $note = null): Scan
    {
        try {
            return DB::transaction(function () use ($qrId, $condition, $note): Scan {
                $dispatch = $this->dispatchFor($qrId);

                if (! $dispatch) {
                    throw ValidationException::withMessages([
                        'qr_id' => 'This QR was never dispatched, so it cannot be returned.',
                    ]);
                }

                if ($existing = $this->returnFor($qrId)) {
                    throw $this->alreadyReturned($existing);
                }

                $return = Scan::create([
                    'qr_id' => $qrId,
                    'type' => ScanType::Return,
                    'return_condition' => $condition,
                    'product_id' => $dispatch->product_id,
                    'platform' => $dispatch->platform,
                    'note' => $note,
                    'scanned_at' => now(),
                ]);

                if ($condition === ReturnCondition::Good) {
                    Product::query()->whereKey($dispatch->product_id)->increment('stock');
                }

                return $return;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['qr_id' => 'This parcel was already returned.']);
        }
    }

    private function alreadyDispatched(Scan $dispatch): ValidationException
    {
        return ValidationException::withMessages([
            'qr_id' => sprintf(
                'This QR was already dispatched on %s (%s, %s).',
                $dispatch->scanned_at->format('d M Y'),
                $dispatch->product->name,
                $dispatch->platform->label(),
            ),
        ]);
    }

    private function alreadyReturned(Scan $return): ValidationException
    {
        return ValidationException::withMessages([
            'qr_id' => sprintf(
                'This parcel was already returned on %s (%s).',
                $return->scanned_at->format('d M Y'),
                $return->return_condition->label(),
            ),
        ]);
    }
}
