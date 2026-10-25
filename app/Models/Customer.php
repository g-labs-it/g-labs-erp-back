<?php

namespace App\Models;

use App\Constants\CustomerConstant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'tenant_id',
    'code',
    'name',
    'phone',
    'phone_other',
    'email',
    'address',
    'city',
    'remarks',
    'is_active',
    'created_by',
    'updated_by',
])]
class Customer extends Model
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
            'is_active' => 'integer',
        ];
    }

    /**
     *
     * Summary: Configure customer code, scoped per tenant
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::creating(function ($model) {
            $lastCustomer = static::withTrashed()
                ->where('tenant_id', '=', $model->tenant_id)
                ->where('code', 'LIKE', CustomerConstant::CODE_PREFIX . '-%')
                ->orderByRaw("CAST(SUBSTRING(code, 5) AS UNSIGNED) DESC")
                ->first();

            if ($lastCustomer) {
                $lastNumber = (int)substr($lastCustomer->code, strlen(CustomerConstant::CODE_PREFIX) + 1);
                $nextNumber = $lastNumber + 1;

            } else {
                $nextNumber = 1;
            }

            $model->code = CustomerConstant::CODE_PREFIX . '-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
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
            ->useLogName('customer');
    }

    /**
     *
     * Summary: Get the tenant this customer belongs to
     *
     * @return BelongsTo
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     *
     * Summary: Get the user who created this customer
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     *
     * Summary: Get the user who last updated this customer
     *
     * @return BelongsTo
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
