<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'tenant_id',
    'production_order_id',
    'production_order_item_id',
    'raw_material_id',
    'quantity',
    'unit_cost',
    'total_cost',
    'returned_date',
    'remarks',
    'created_by',
])]
class ProductionMaterialReturn extends Model
{
    use LogsActivity;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'production_order_id' => 'integer',
            'production_order_item_id' => 'integer',
            'raw_material_id' => 'integer',
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:4',
            'total_cost' => 'decimal:2',
            'returned_date' => 'date:Y-m-d',
        ];
    }

    /**
     *
     * Summary: Configure activity logging options
     *
     * @return LogOptions
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('production material return');
    }

    /**
     *
     * Summary: Get the production order the raw material was returned from
     *
     * @return BelongsTo
     */
    public function productionOrder(): BelongsTo
    {
        return $this->belongsTo(ProductionOrder::class);
    }

    /**
     *
     * Summary: Get the raw material that was returned
     *
     * @return BelongsTo
     */
    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the user who recorded this return
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
