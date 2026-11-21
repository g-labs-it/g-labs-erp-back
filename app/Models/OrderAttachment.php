<?php

namespace App\Models;

use App\Constants\OrderAttachmentConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'tenant_id',
    'order_id',
    'file_path',
    'original_name',
    'mime_type',
    'size',
    'created_by',
])]
#[Hidden(['file_path'])]
#[Appends(['is_viewable'])]
class OrderAttachment extends Model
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
            'order_id' => 'integer',
            'size' => 'integer',
        ];
    }

    /**
     *
     * Summary: Whether the browser can show the file (an image or a PDF); anything else is downloaded
     *
     * @return Attribute
     */
    protected function isViewable(): Attribute
    {
        return Attribute::get(fn() => in_array($this->mime_type, OrderAttachmentConstant::VIEWABLE_MIME_TYPES, true));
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
            ->logOnly(['order_id', 'original_name', 'mime_type', 'size'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('order attachment');
    }

    /**
     *
     * Summary: Get the order this file belongs to
     *
     * @return BelongsTo
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     *
     * Summary: Get the user who uploaded this file
     *
     * @return BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
