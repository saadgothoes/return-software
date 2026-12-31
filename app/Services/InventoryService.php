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
