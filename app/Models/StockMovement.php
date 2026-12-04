<?php

namespace App\Models;

use App\Constants\StockMovementConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'tenant_id',
    'product_variant_id',
    'product_batch_id',
    'type',
    'quantity',
    'balance_after',
    'unit_cost',
    'reference_type',
    'reference_id',
    'remarks',
    'created_by',
])]
#[Appends(['type_label'])]
class StockMovement extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'product_variant_id' => 'integer',
            'product_batch_id' => 'integer',
            'type' => 'integer',
            'quantity' => 'decimal:3',
            'balance_after' => 'decimal:3',
            'unit_cost' => 'decimal:4',
        ];
    }

    /**
     *
     * Summary: Human-readable movement type
     *
     * @return Attribute
     */
    protected function typeLabel(): Attribute
    {
        return Attribute::get(fn() => StockMovementConstant::TYPES[$this->type] ?? null);
    }

    /**
     *
     * Summary: Get the variant whose stock moved
     *
     * @return BelongsTo
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the batch the stock moved in or out of
     *
     * @return BelongsTo
     */
    public function productBatch(): BelongsTo
    {
        return $this->belongsTo(ProductBatch::class);
    }

    /**
     *
     * Summary: Get the order or purchase that caused the movement
     *
     * @return MorphTo
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     *
     * Summary: Get the user who recorded this movement
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
