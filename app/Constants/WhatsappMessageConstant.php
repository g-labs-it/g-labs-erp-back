<?php

namespace App\Constants;

class WhatsappMessageConstant
{
    const int DIRECTION_IN = 1;
    const int DIRECTION_OUT = 2;

    const int SENDER_CUSTOMER = 1;
    const int SENDER_BOT = 2;
    const int SENDER_STAFF = 3;

    const array SENDERS = [
        self::SENDER_CUSTOMER => 'Customer',
        self::SENDER_BOT => 'Bot',
        self::SENDER_STAFF => 'Staff',
    ];

    const string TYPE_TEXT = 'text';
    const string TYPE_IMAGE = 'image';
    const string TYPE_DOCUMENT = 'document';
    const string TYPE_AUDIO = 'audio';
    const string TYPE_VIDEO = 'video';
    const string TYPE_STICKER = 'sticker';
    const string TYPE_LOCATION = 'location';
    const string TYPE_CONTACTS = 'contacts';
    const string TYPE_UNSUPPORTED = 'unsupported';

    // Message types that carry a file WhatsApp keeps until we download it
    const array MEDIA_TYPES = [
        self::TYPE_IMAGE,
        self::TYPE_DOCUMENT,
        self::TYPE_AUDIO,
        self::TYPE_VIDEO,
        self::TYPE_STICKER,
    ];

    // received: from the customer; suggested: a bot reply in trial mode, never sent;
    // sent / delivered / read / failed: what WhatsApp reports for our replies
    const string STATUS_RECEIVED = 'received';
    const string STATUS_SUGGESTED = 'suggested';
    const string STATUS_SENT = 'sent';
    const string STATUS_DELIVERED = 'delivered';
    const string STATUS_READ = 'read';
    const string STATUS_FAILED = 'failed';

    // Delivery updates can arrive out of order; a status never moves back down this list
    const array STATUS_RANK = [
        self::STATUS_SENT => 1,
        self::STATUS_DELIVERED => 2,
        self::STATUS_READ => 3,
        self::STATUS_FAILED => 4,
    ];

    // WhatsApp's limit for one text message
    const int MAX_BODY_LENGTH = 4096;

    // Files larger than this are not downloaded (WhatsApp allows documents up to 100 MB)
    const int MAX_MEDIA_BYTES = 25 * 1024 * 1024;

    // Shown in the browser; anything else is always downloaded
    const array VIEWABLE_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
        'application/pdf',
        'audio/ogg',
        'audio/mpeg',
        'audio/aac',
        'audio/mp4',
        'video/mp4',
    ];

    // Files the bot can look at itself: photos (artwork, product photos, payment slips) and PDFs
    const array AI_IMAGE_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];
    const int AI_MAX_IMAGE_BYTES = 5 * 1024 * 1024;
    const string AI_PDF_MIME_TYPE = 'application/pdf';
    const int AI_MAX_PDF_BYTES = 10 * 1024 * 1024;
}
