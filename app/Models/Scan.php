<?php

namespace App\Models;

use App\Enums\Platform;
use App\Enums\ReturnCondition;
use App\Enums\ScanType;
use App\Models\Concerns\BelongsToUser;
use Carbon\CarbonInterface;
use Database\Factories\ScanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A dispatch of `quantity` parcels (no QR id), or the return of one parcel
 * identified by its QR id.
 */
#[Fillable(['qr_id', 'type', 'return_condition', 'product_id', 'platform', 'quantity', 'note', 'scanned_at'])]
class Scan extends Model
{
    use BelongsToUser;

    /** @use HasFactory<ScanFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @var array<string, int>
     */
    protected $attributes = [
        'quantity' => 1,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ScanType::class,
            'return_condition' => ReturnCondition::class,
            'platform' => Platform::class,
            'quantity' => 'integer',
            'scanned_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @param  Builder<Scan>  $query
     */
    #[Scope]
    protected function dispatches(Builder $query): void
    {
        $query->where('type', ScanType::Dispatch);
    }

    /**
     * @param  Builder<Scan>  $query
     */
    #[Scope]
    protected function returns(Builder $query): void
    {
        $query->where('type', ScanType::Return);
    }

    /**
     * @param  Builder<Scan>  $query
     */
    #[Scope]
    protected function damaged(Builder $query): void
    {
        $query->where('return_condition', ReturnCondition::Damaged);
    }

    /**
     * Either bound may be null, which leaves that side open.
     *
     * @param  Builder<Scan>  $query
     */
    #[Scope]
    protected function scannedBetween(Builder $query, ?CarbonInterface $from, ?CarbonInterface $to): void
    {
        $query
            ->when($from, fn (Builder $query) => $query->where('scanned_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('scanned_at', '<=', $to));
    }

    /**
     * Case-insensitive contains-match on the QR id (PostgreSQL LIKE is case
     * sensitive). "!" is the escape character because SQLite has no default one.
     *
     * @param  Builder<Scan>  $query
     */
    #[Scope]
    protected function matchingQr(Builder $query, string $term): void
    {
        $escaped = strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']);

        $query->whereRaw("lower(qr_id) like lower(?) escape '!'", ["%{$escaped}%"]);
    }
}
