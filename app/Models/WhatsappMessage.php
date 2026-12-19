<?php

namespace App\Models;

use App\Constants\WhatsappMessageConstant;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tenant_id',
    'whatsapp_conversation_id',
    'wa_message_id',
    'direction',
    'sender',
    'sent_by',
    'type',
    'body',
    'media_id',
    'media_path',
    'media_mime',
    'media_name',
    'media_size',
    'status',
    'error',
])]
#[Hidden(['media_id', 'media_path'])]
#[Appends(['sender_label', 'has_media', 'is_viewable'])]
class WhatsappMessage extends Model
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
            'whatsapp_conversation_id' => 'integer',
            'direction' => 'integer',
            'sender' => 'integer',
            'sent_by' => 'integer',
            'media_size' => 'integer',
        ];
    }

    /**
     *
     * Summary: Human-readable sender
     *
     * @return Attribute
     */
    protected function senderLabel(): Attribute
    {
        return Attribute::get(fn() => WhatsappMessageConstant::SENDERS[$this->sender] ?? null);
    }

    /**
     *
     * Summary: Whether the customer's photo or file has been downloaded and can be opened
     *
     * @return Attribute
     */
    protected function hasMedia(): Attribute
    {
        return Attribute::get(fn() => $this->media_path !== null);
    }

    /**
     *
     * Summary: Whether the file can be shown in the browser instead of downloaded
     *
     * @return Attribute
     */
    protected function isViewable(): Attribute
    {
        return Attribute::get(
            fn() => $this->media_path !== null
                && in_array($this->media_mime, WhatsappMessageConstant::VIEWABLE_MIME_TYPES, true)
        );
    }

    /**
     *
     * Summary: Get the chat this message belongs to
     *
     * @return BelongsTo
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(WhatsappConversation::class, 'whatsapp_conversation_id');
    }

    /**
     *
     * Summary: Get the staff member who sent this reply
     *
     * @return BelongsTo
     */
    public function sentBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
