<?php

namespace App\Models;

use App\Constants\OrderPaymentConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'tenant_id',
    'expense_category_id',
    'expense_date',
    'amount',
    'payment_method',
    'reference',
    'remarks',
    'created_by',
    'updated_by',
])]
#[Appends([
    'payment_method_label',
])]
class Expense extends Model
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
            'expense_category_id' => 'integer',
            'expense_date' => 'date:Y-m-d',
            'amount' => 'decimal:2',
            'payment_method' => 'integer',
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
            ->useLogName('expense');
    }

    /**
     *
     * Summary: Get the label for how the expense was paid
     *
     * @return string|null
     */
    public function getPaymentMethodLabelAttribute(): string|null
    {
        return OrderPaymentConstant::METHODS[$this->payment_method] ?? null;
    }

    /**
     *
     * Summary: Get the category of this expense (a deleted one too)
     *
     * @return BelongsTo
     */
    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the user who created this expense
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     *
     * Summary: Get the user who last updated this expense
     *
     * @return BelongsTo
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
