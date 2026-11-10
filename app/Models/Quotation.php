<?php

namespace App\Models;

use App\Constants\QuotationConstant;
use App\Constants\TenantSettingConstant;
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
    'customer_id',
    'code',
    'status',
    'valid_until',
    'subtotal',
    'discount_type',
    'discount_value',
    'discount',
    'delivery_fee',
    'total',
    'remarks',
    'order_id',
    'converted_at',
    'created_by',
    'updated_by',
])]
#[Appends(['status_label', 'is_expired'])]
class Quotation extends Model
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
            'customer_id' => 'integer',
            'status' => 'integer',
            'valid_until' => 'date:Y-m-d',
            'subtotal' => 'decimal:2',
            'discount_type' => 'integer',
            'discount_value' => 'decimal:2',
            'discount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'order_id' => 'integer',
            'converted_at' => 'datetime',
        ];
    }

    /**
     *
     * Summary: Configure quotation code, scoped per tenant
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::creating(function ($model) {
            $lastQuotation = static::withTrashed()
                ->where('tenant_id', '=', $model->tenant_id)
                ->where('code', 'LIKE', QuotationConstant::CODE_PREFIX . '-%')
                ->orderByRaw("CAST(SUBSTRING(code, 5) AS UNSIGNED) DESC")
                ->first();

            if ($lastQuotation) {
                $lastNumber = (int)substr($lastQuotation->code, strlen(QuotationConstant::CODE_PREFIX) + 1);
                $nextNumber = $lastNumber + 1;

            } else {
                $nextNumber = 1;
            }

            $model->code = QuotationConstant::CODE_PREFIX . '-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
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
            ->useLogName('quotation');
    }

    /**
     *
     * Summary: Human-readable quotation status
     *
     * @return Attribute
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn() => QuotationConstant::STATUSES[$this->status] ?? null);
    }

    /**
     *
     * Summary: Whether the validity date has passed (in the shop's date) without the quotation
     * being converted
     *
     * @return Attribute
     */
    protected function isExpired(): Attribute
    {
        return Attribute::get(fn() => $this->valid_until !== null
            && $this->status !== QuotationConstant::STATUS_CONVERTED
            && $this->valid_until->toDateString() < now(TenantSettingConstant::DEFAULT_TIMEZONE)->toDateString());
    }

    /**
     *
     * Summary: Get the tenant this quotation belongs to
     *
     * @return BelongsTo
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     *
     * Summary: Get the customer the quotation is for
     *
     * @return BelongsTo
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the items of this quotation, in display order
     *
     * @return HasMany
     */
    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('position');
    }

    /**
     *
     * Summary: Get the order this quotation was converted to
     *
     * @return BelongsTo
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the user who created this quotation
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     *
     * Summary: Get the user who last updated this quotation
     *
     * @return BelongsTo
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
