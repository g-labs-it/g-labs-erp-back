<?php

namespace App\Models;

use App\Constants\WhatsappConversationConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'tenant_id',
    'customer_id',
    'wa_id',
    'phone',
    'contact_name',
    'status',
    'handoff_reason',
    'handoff_summary',
    'handed_off_at',
    'assigned_to',
    'unread_count',
    'last_message_at',
    'last_inbound_at',
    'ai_input_tokens',
    'ai_output_tokens',
    'ai_cache_read_tokens',
    'ai_cache_write_tokens',
])]
#[Appends(['status_label', 'handoff_reason_label', 'reply_window_ends_at', 'can_reply'])]
class WhatsappConversation extends Model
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
            'customer_id' => 'integer',
            'status' => 'integer',
            'handed_off_at' => 'datetime',
            'assigned_to' => 'integer',
            'unread_count' => 'integer',
            'last_message_at' => 'datetime',
            'last_inbound_at' => 'datetime',
            'ai_input_tokens' => 'integer',
            'ai_output_tokens' => 'integer',
            'ai_cache_read_tokens' => 'integer',
            'ai_cache_write_tokens' => 'integer',
        ];
    }

    /**
     *
     * Summary: Human-readable status
     *
     * @return Attribute
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn() => WhatsappConversationConstant::STATUSES[$this->status] ?? null);
    }

    /**
     *
     * Summary: Human-readable reason the chat was handed over to staff
     *
     * @return Attribute
     */
    protected function handoffReasonLabel(): Attribute
    {
        return Attribute::get(
            fn() => WhatsappConversationConstant::HANDOFF_REASONS[$this->handoff_reason] ?? null
        );
    }

    /**
     *
     * Summary: When WhatsApp stops allowing free-form replies (24 hours after the customer's
     * last message)
     *
     * @return Attribute
     */
    protected function replyWindowEndsAt(): Attribute
    {
        return Attribute::get(
            fn() => $this->last_inbound_at?->copy()->addHours(WhatsappConversationConstant::SERVICE_WINDOW_HOURS)
        );
    }

    /**
     *
     * Summary: Whether staff can still reply to this chat
     *
     * @return Attribute
     */
    protected function canReply(): Attribute
    {
        return Attribute::get(fn() => $this->reply_window_ends_at !== null && $this->reply_window_ends_at->isFuture());
    }

    /**
     *
     * Summary: Get the tenant this chat belongs to
     *
     * @return BelongsTo
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     *
     * Summary: Get the customer with this phone number, if there is one
     *
     * @return BelongsTo
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /**
     *
     * Summary: Get the staff member handling this chat
     *
     * @return BelongsTo
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     *
     * Summary: Get the messages of this chat
     *
     * @return HasMany
     */
    public function messages(): HasMany
    {
        return $this->hasMany(WhatsappMessage::class);
    }

    /**
     *
     * Summary: Get the latest message of this chat
     *
     * @return HasOne
     */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(WhatsappMessage::class)->latestOfMany();
    }
}
