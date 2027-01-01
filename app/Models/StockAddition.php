<?php

namespace App\Models;

use Database\Factories\StockAdditionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'quantity', 'note'])]
class StockAddition extends Model
{
    /** @use HasFactory<StockAdditionFactory> */
    use HasFactory;

    /**
     * An addition belongs to whoever owns its product. The product's own scope
     * applies inside `whereHas`, so other users' history stays hidden.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('user', function (Builder $query): void {
            $query->whereHas('product');
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    /**
     * Whether units were taken out by a stock correction rather than added.
     */
    public function isRemoval(): bool
    {
        return $this->quantity < 0;
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
