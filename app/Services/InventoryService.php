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
     * Set the stock to the number that is really there. The difference is kept in the
     * stock history, as a negative entry when units are taken out.
     *
     * @throws ValidationException when the stock changed since the user saw it
     */
    public function correctStock(Product $product, int $stock, int $seen): void
    {
        DB::transaction(function () use ($product, $stock, $seen): void {
            $current = Product::query()->lockForUpdate()->findOrFail($product->getKey());

            if ($current->stock !== $seen) {
                throw ValidationException::withMessages([
                    'correct_stock' => "The stock changed to {$current->stock} in the meantime. Check the number and save again.",
                ]);
            }

            if ($stock === $seen) {
                return;
            }

            $current->stockAdditions()->create(['quantity' => $stock - $seen, 'note' => 'Stock corrected']);
            $current->forceFill(['stock' => $stock])->save();
        });
    }

    /**
     * Correct a wrongly entered addition; the stock moves by the difference.
     *
     * @throws ValidationException when the units to take back are no longer in stock
     */
    public function updateAddition(StockAddition $addition, int $quantity, ?string $note = null): StockAddition
    {
        return DB::transaction(function () use ($addition, $quantity, $note): StockAddition {
            $current = StockAddition::query()->lockForUpdate()->findOrFail($addition->getKey());
            $difference = $quantity - $current->quantity;

            if ($difference > 0) {
                Product::query()->whereKey($current->product_id)->increment('stock', $difference);
            } elseif ($difference < 0) {
                $this->takeBack($current->product_id, -$difference);
            }

            $current->update(['quantity' => $quantity, 'note' => $note]);

            return $current;
        });
    }

    /**
     * Remove an addition that should never have been made, along with its units.
     *
     * @throws ValidationException when those units are no longer in stock
     */
    public function removeAddition(StockAddition $addition): void
    {
        DB::transaction(function () use ($addition): void {
            $current = StockAddition::query()->lockForUpdate()->findOrFail($addition->getKey());

            $this->takeBack($current->product_id, $current->quantity);

            $current->delete();
        });
    }

    /**
     * Send parcels out: takes them from stock and logs one dispatch entry.
     *
     * @throws ValidationException when the product does not have that many in stock
     */
    public function dispatch(Product $product, Platform $platform, int $quantity): Scan
    {
        return DB::transaction(function () use ($product, $platform, $quantity): Scan {
            $decremented = Product::query()
                ->whereKey($product->getKey())
                ->where('stock', '>=', $quantity)
                ->decrement('stock', $quantity);

            if ($decremented === 0) {
                $stock = (int) Product::query()->whereKey($product->getKey())->value('stock');

                throw ValidationException::withMessages([
                    'quantity' => "{$product->name} has only {$stock} in stock, so {$quantity} cannot be dispatched.",
                ]);
            }

            return Scan::create([
                'type' => ScanType::Dispatch,
                'product_id' => $product->getKey(),
                'platform' => $platform,
                'quantity' => $quantity,
                'scanned_at' => now(),
            ]);
        });
    }

    /**
     * Take one parcel back. Good returns go back into stock; damaged ones do not.
     *
     * @throws ValidationException when the QR was already returned
     */
    public function registerReturn(string $qrId, Product $product, Platform $platform, ReturnCondition $condition, ?string $note = null): Scan
    {
        try {
            return DB::transaction(function () use ($qrId, $product, $platform, $condition, $note): Scan {
                if ($existing = $this->returnFor($qrId)) {
                    throw $this->alreadyReturned($existing);
                }

                $return = Scan::create([
                    'qr_id' => $qrId,
                    'type' => ScanType::Return,
                    'return_condition' => $condition,
                    'product_id' => $product->getKey(),
                    'platform' => $platform,
                    'note' => $note,
                    'scanned_at' => now(),
                ]);

                if ($condition === ReturnCondition::Good) {
                    Product::query()->whereKey($product->getKey())->increment('stock');
                }

                return $return;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['qr_id' => 'This parcel was already returned.']);
        }
    }

    /**
     * Lower the stock for a correction, never below zero.
     */
    private function takeBack(int $productId, int $units): void
    {
        $decremented = Product::query()
            ->whereKey($productId)
            ->where('stock', '>=', $units)
            ->decrement('stock', $units);

        if ($decremented === 0) {
            $stock = (int) Product::query()->whereKey($productId)->value('stock');

            throw ValidationException::withMessages([
                'quantity' => "Only {$stock} are left in stock, so {$units} cannot be taken back. The rest was already dispatched or corrected.",
            ]);
        }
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
