<?php

namespace App\Constants;

class QuotationConstant
{
    const string CODE_PREFIX = 'QUO';

    const int STATUS_DRAFT = 1;
    const int STATUS_SENT = 2;
    const int STATUS_ACCEPTED = 3;
    const int STATUS_REJECTED = 4;
    const int STATUS_CONVERTED = 5;

    const array STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_SENT => 'Sent',
        self::STATUS_ACCEPTED => 'Accepted',
        self::STATUS_REJECTED => 'Rejected',
        self::STATUS_CONVERTED => 'Converted',
    ];

    // The statuses a user may set by hand; converted is set only by creating the order
    const array MANUAL_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_SENT,
        self::STATUS_ACCEPTED,
        self::STATUS_REJECTED,
    ];

    // A rejected quotation must be reopened (set back to draft, sent or accepted) first
    const array CONVERTIBLE_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_SENT,
        self::STATUS_ACCEPTED,
    ];

    // How long a new quotation is valid for when the form doesn't say
    const int DEFAULT_VALIDITY_DAYS = 14;
}
