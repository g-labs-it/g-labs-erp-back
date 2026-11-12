<?php

namespace App\Models;

use App\Constants\RawMaterialMovementConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'tenant_id',
    'raw_material_id',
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
class RawMaterialMovement extends Model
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
            'raw_material_id' => 'integer',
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
        return Attribute::get(fn() => RawMaterialMovementConstant::TYPES[$this->type] ?? null);
    }

    /**
     *
     * Summary: Get the raw material whose stock moved
     *
     * @return BelongsTo
     */
    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the purchase (or later production order) that caused the movement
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
