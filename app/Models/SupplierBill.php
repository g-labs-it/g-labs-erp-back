<?php

namespace App\Models;

use App\Constants\OrderConstant;
use App\Constants\SupplierBillConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'tenant_id',
    'supplier_id',
    'code',
    'bill_date',
    'status',
    'total',
    'paid_amount',
    'payment_status',
    'remarks',
    'cancelled_at',
    'created_by',
    'updated_by',
])]
#[Appends(['status_label', 'payment_status_label'])]
class SupplierBill extends Model
{
    use SoftDeletes, LogsActivity;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'supplier_id' => 'integer',
            'bill_date' => 'date:Y-m-d',
            'status' => 'integer',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'payment_status' => 'integer',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     *
     * Summary: Configure supplier bill code, scoped per tenant
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::creating(function ($model) {
            $prefixLength = strlen(SupplierBillConstant::CODE_PREFIX) + 1;

            $lastSupplierBill = static::withTrashed()
                ->where('tenant_id', '=', $model->tenant_id)
                ->where('code', 'LIKE', SupplierBillConstant::CODE_PREFIX . '-%')
                ->orderByRaw('CAST(SUBSTRING(code, ' . ($prefixLength + 1) . ') AS UNSIGNED) DESC')
                ->first();

            $nextNumber = $lastSupplierBill
                ? (int)substr($lastSupplierBill->code, $prefixLength) + 1
                : 1;

            $model->code = SupplierBillConstant::CODE_PREFIX . '-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        });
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
            ->useLogName('supplier bill');
    }

    /**
     *
     * Summary: Human-readable bill status
     *
     * @return Attribute
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn() => SupplierBillConstant::STATUSES[$this->status ?? ''] ?? null);
    }

    /**
     *
     * Summary: Human-readable payment status (the same as order payment statuses)
     *
     * @return Attribute
     */
    protected function paymentStatusLabel(): Attribute
    {
        return Attribute::get(fn() => OrderConstant::PAYMENT_STATUSES[$this->payment_status ?? ''] ?? null);
    }

    /**
     *
     * Summary: Get the tenant this bill belongs to
     *
     * @return BelongsTo
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     *
     * Summary: Get the supplier this bill is for
     *
     * @return BelongsTo
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the production steps on this bill, by production order then position
     *
     * @return HasMany
     */
    public function lines(): HasMany
    {
        return $this->hasMany(ProductionOrderCost::class)
            ->orderBy('production_order_id')
            ->orderBy('position');
    }

    /**
     *
     * Summary: Get the payments of this bill, newest first
     *
     * @return HasMany
     */
    public function payments(): HasMany
    {
        return $this->hasMany(SupplierBillPayment::class)->orderByDesc('paid_at')->orderByDesc('id');
    }

    /**
     *
     * Summary: Get the user who created this bill
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     *
     * Summary: Get the user who last updated this bill
     *
     * @return BelongsTo
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
