<?php

namespace App\Models;

use App\Constants\OrderConstant;
use App\Constants\PurchaseConstant;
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
    'status',
    'purchase_date',
    'supplier_reference',
    'subtotal',
    'discount_type',
    'discount_value',
    'discount',
    'delivery_fee',
    'total',
    'paid_amount',
    'payment_status',
    'received_at',
    'remarks',
    'created_by',
    'updated_by',
])]
#[Appends(['status_label', 'payment_status_label'])]
class Purchase extends Model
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
            'status' => 'integer',
            'purchase_date' => 'date:Y-m-d',
            'subtotal' => 'decimal:2',
            'discount_type' => 'integer',
            'discount_value' => 'decimal:2',
            'discount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'payment_status' => 'integer',
            'received_at' => 'datetime',
        ];
    }

    /**
     *
     * Summary: Configure purchase code, scoped per tenant
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::creating(function ($model) {
            $lastPurchase = static::withTrashed()
                ->where('tenant_id', '=', $model->tenant_id)
                ->where('code', 'LIKE', PurchaseConstant::CODE_PREFIX . '-%')
                ->orderByRaw("CAST(SUBSTRING(code, 5) AS UNSIGNED) DESC")
                ->first();

            if ($lastPurchase) {
                $lastNumber = (int)substr($lastPurchase->code, strlen(PurchaseConstant::CODE_PREFIX) + 1);
                $nextNumber = $lastNumber + 1;

            } else {
                $nextNumber = 1;
            }

            $model->code = PurchaseConstant::CODE_PREFIX . '-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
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
            ->useLogName('purchase');
    }

    /**
     *
     * Summary: Human-readable purchase status
     *
     * @return Attribute
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn() => PurchaseConstant::STATUSES[$this->status ?? ''] ?? null);
    }

    /**
     *
     * Summary: Human-readable payment status (shared with orders)
     *
     * @return Attribute
     */
    protected function paymentStatusLabel(): Attribute
    {
        return Attribute::get(fn() => OrderConstant::PAYMENT_STATUSES[$this->payment_status ?? ''] ?? null);
    }

    /**
     *
     * Summary: Get the tenant this purchase belongs to
     *
     * @return BelongsTo
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     *
     * Summary: Get the supplier the purchase is from
     *
     * @return BelongsTo
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the items of this purchase, in display order
     *
     * @return HasMany
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class)->orderBy('position');
    }

    /**
     *
     * Summary: Get the payments made to the supplier for this purchase, latest first
     *
     * @return HasMany
     */
    public function payments(): HasMany
    {
        return $this->hasMany(PurchasePayment::class)->orderBy('paid_at', 'DESC')->orderBy('id', 'DESC');
    }

    /**
     *
     * Summary: Get the scanned supplier invoices attached to this purchase, oldest first
     *
     * @return HasMany
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(PurchaseAttachment::class)->orderBy('id');
    }

    /**
     *
     * Summary: Get the user who created this purchase
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     *
     * Summary: Get the user who last updated this purchase
     *
     * @return BelongsTo
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
