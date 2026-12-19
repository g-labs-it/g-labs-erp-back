<?php

namespace App\Constants;

class WhatsappConversationConstant
{
    // Who answers the chat: the bot, nobody yet (handed over), a staff member, or nobody (closed)
    const int STATUS_BOT = 1;
    const int STATUS_WAITING_STAFF = 2;
    const int STATUS_WITH_STAFF = 3;
    const int STATUS_CLOSED = 4;

    const array STATUSES = [
        self::STATUS_BOT => 'Bot Answering',
        self::STATUS_WAITING_STAFF => 'Needs Staff',
        self::STATUS_WITH_STAFF => 'With Staff',
        self::STATUS_CLOSED => 'Closed',
    ];

    // What staff can set by hand: give it back to the bot, take it over, or close it
    const array STAFF_STATUSES = [
        self::STATUS_BOT,
        self::STATUS_WITH_STAFF,
        self::STATUS_CLOSED,
    ];

    // Why a chat was handed over to staff. The bot picks one of the first ones; the last three
    // are set by the system
    const string HANDOFF_ORDER = 'order';
    const string HANDOFF_ARTWORK_PRICING = 'artwork_pricing';
    const string HANDOFF_QUOTATION = 'quotation';
    const string HANDOFF_SAMPLE = 'sample';
    const string HANDOFF_BULK_ORDER = 'bulk_order';
    const string HANDOFF_PAYMENT = 'payment';
    const string HANDOFF_COMPLAINT = 'complaint';
    const string HANDOFF_WANTS_HUMAN = 'wants_human';
    const string HANDOFF_OTHER = 'other';
    const string HANDOFF_BOT_ERROR = 'bot_error';
    const string HANDOFF_REPLY_LIMIT = 'reply_limit';
    const string HANDOFF_NOT_CONNECTED = 'not_connected';

    const array HANDOFF_REASONS = [
        self::HANDOFF_ORDER => 'Wants to order',
        self::HANDOFF_ARTWORK_PRICING => 'Artwork to price',
        self::HANDOFF_QUOTATION => 'Quotation',
        self::HANDOFF_SAMPLE => 'Sample',
        self::HANDOFF_BULK_ORDER => 'Bulk / corporate order',
        self::HANDOFF_PAYMENT => 'Payment',
        self::HANDOFF_COMPLAINT => 'Complaint',
        self::HANDOFF_WANTS_HUMAN => 'Asked for a person',
        self::HANDOFF_OTHER => 'Other',
        self::HANDOFF_BOT_ERROR => 'Bot could not reply',
        self::HANDOFF_REPLY_LIMIT => 'Too many bot replies',
        self::HANDOFF_NOT_CONNECTED => 'Claude AI not connected',
    ];

    // The reasons the bot may give when it hands a chat over
    const array BOT_HANDOFF_REASONS = [
        self::HANDOFF_ORDER,
        self::HANDOFF_ARTWORK_PRICING,
        self::HANDOFF_QUOTATION,
        self::HANDOFF_SAMPLE,
        self::HANDOFF_BULK_ORDER,
        self::HANDOFF_PAYMENT,
        self::HANDOFF_COMPLAINT,
        self::HANDOFF_WANTS_HUMAN,
        self::HANDOFF_OTHER,
    ];

    // WhatsApp only allows free-form replies within this many hours of the customer's last message
    const int SERVICE_WINDOW_HOURS = 24;

    // Messages returned with a chat, latest ones
    const int MESSAGES_LIMIT = 200;
}
