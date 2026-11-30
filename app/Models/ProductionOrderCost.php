<?php

namespace App\Models;

use App\Constants\ProductionOrderConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'production_order_id',
    'cost_type_id',
    'supplier_id',
    'type',
    'description',
    'unit_amount',
    'quantity',
    'amount',
    'done_quantity',
    'done_date',
    'owed_amount',
    'supplier_bill_id',
    'position',
])]
#[Appends(['type_label'])]
class ProductionOrderCost extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'production_order_id' => 'integer',
            'cost_type_id' => 'integer',
            'supplier_id' => 'integer',
            'type' => 'integer',
            'unit_amount' => 'decimal:2',
            'quantity' => 'decimal:3',
            'amount' => 'decimal:2',
            'done_quantity' => 'decimal:3',
            'done_date' => 'date:Y-m-d',
            'owed_amount' => 'decimal:2',
            'supplier_bill_id' => 'integer',
            'position' => 'integer',
        ];
    }

    /**
     *
     * Summary: Human-readable kind of cost (per unit or extra)
     *
     * @return Attribute
     */
    protected function typeLabel(): Attribute
    {
        return Attribute::get(fn() => ProductionOrderConstant::COST_KINDS[$this->type ?? ''] ?? null);
    }

    /**
     *
     * Summary: Get the production order this cost belongs to
     *
     * @return BelongsTo
     */
    public function productionOrder(): BelongsTo
    {
        return $this->belongsTo(ProductionOrder::class);
    }

    /**
     *
     * Summary: Get the kind of cost (labour, cutting...)
     *
     * @return BelongsTo
     */
    public function costType(): BelongsTo
    {
        return $this->belongsTo(CostType::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the supplier doing this step, when it is outsourced
     *
     * @return BelongsTo
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the supplier bill this done step is on, if billed
     *
     * @return BelongsTo
     */
    public function supplierBill(): BelongsTo
    {
        return $this->belongsTo(SupplierBill::class);
    }

    /**
     *
     * Summary: What this line costs the batch: what the supplier is owed once its step is done,
     * otherwise the planned amount
     *
     * @return float
     */
    public function currentAmount(): float
    {
        return $this->supplier_id && $this->done_date !== null
            ? round((float)$this->owed_amount, 2)
            : round((float)$this->amount, 2);
    }

    /**
     *
     * Summary: How many units a per-unit line covers: its own quantity when the step is split,
     * otherwise the whole batch
     *
     * @param float $batchQuantity
     * @return float
     */
    public function unitsCovered(float $batchQuantity): float
    {
        return $this->quantity !== null ? round((float)$this->quantity, 3) : round($batchQuantity, 3);
    }

    /**
     *
     * Summary: What the supplier is owed for a done step: the amount per unit times the quantity
     * done for a per-unit line, or the line's amount for a batch line
     *
     * @param float|null $doneQuantity
     * @return float
     */
    public function owedFor(float|null $doneQuantity): float
    {
        return $this->type === ProductionOrderConstant::COST_PER_UNIT
            ? round((float)$this->unit_amount * (float)$doneQuantity, 2)
            : round((float)$this->amount, 2);
    }
}
