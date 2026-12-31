<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * `stock` is deliberately not fillable: it only changes through InventoryService.
 */
#[Fillable(['name', 'sku', 'weight_grams', 'cost_price', 'sale_price', 'low_stock_level', 'notes'])]
class Product extends Model
{
    use BelongsToUser;

    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * @var array<string, int>
     */
    protected $attributes = [
        'stock' => 0,
        'low_stock_level' => 5,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight_grams' => 'integer',
            'cost_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'stock' => 'integer',
            'low_stock_level' => 'integer',
        ];
    }

    /**
     * @return HasMany<Scan, $this>
     */
    public function scans(): HasMany
    {
        return $this->hasMany(Scan::class);
    }

    /**
     * @return HasMany<StockAddition, $this>
     */
    public function stockAdditions(): HasMany
    {
        return $this->hasMany(StockAddition::class);
    }

    public function isLowOnStock(): bool
    {
        return $this->stock <= $this->low_stock_level;
    }

    /**
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function lowOnStock(Builder $query): void
    {
        $query->whereColumn('stock', '<=', 'low_stock_level');
    }
}
