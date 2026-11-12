<?php

namespace App\Constants;

class PurchaseConstant
{
    const string CODE_PREFIX = 'PUR';

    // Numbered in the order a purchase moves through them
    const int STATUS_DRAFT = 1;
    const int STATUS_ORDERED = 2;
    const int STATUS_RECEIVED = 3;
    const int STATUS_CANCELLED = 4;

    const array STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_ORDERED => 'Ordered',
        self::STATUS_RECEIVED => 'Received',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    // Where each status may move next. Receiving adds the items to stock; cancelling a received
    // purchase takes them back out
    const array TRANSITIONS = [
        self::STATUS_DRAFT => [self::STATUS_ORDERED, self::STATUS_RECEIVED, self::STATUS_CANCELLED],
        self::STATUS_ORDERED => [self::STATUS_RECEIVED, self::STATUS_CANCELLED],
        self::STATUS_RECEIVED => [self::STATUS_CANCELLED],
        self::STATUS_CANCELLED => [],
    ];

    // Statuses in which the purchase can be edited (its items aren't in stock yet)
    const array EDITABLE_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_ORDERED,
    ];

    // Statuses in which the purchase can be deleted (it holds no stock; payments are checked too)
    const array DELETABLE_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_CANCELLED,
    ];

    // Statuses in which supplier payments can be added
    const array PAYABLE_STATUSES = [
        self::STATUS_ORDERED,
        self::STATUS_RECEIVED,
    ];
}
