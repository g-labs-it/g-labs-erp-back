<?php

namespace App\Constants;

class ProductionOrderConstant
{
    const string CODE_PREFIX = 'MFG';

    // Numbered in the order a production order moves through them
    const int STATUS_DRAFT = 1;
    const int STATUS_IN_PROGRESS = 2;
    const int STATUS_COMPLETED = 3;
    const int STATUS_CANCELLED = 4;

    const array STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    // Where each status may move next. Starting takes the raw materials out of stock; completing
    // adds the finished products (and takes the materials out first if it was never started);
    // cancelling puts back whatever was moved
    const array TRANSITIONS = [
        self::STATUS_DRAFT => [self::STATUS_IN_PROGRESS, self::STATUS_COMPLETED, self::STATUS_CANCELLED],
        self::STATUS_IN_PROGRESS => [self::STATUS_COMPLETED, self::STATUS_CANCELLED],
        self::STATUS_COMPLETED => [self::STATUS_CANCELLED],
        self::STATUS_CANCELLED => [],
    ];

    // Statuses a production order can be created in
    const array CREATE_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
    ];

    // Statuses in which the order can be edited (nothing has left stock yet)
    const array EDITABLE_STATUSES = [
        self::STATUS_DRAFT,
    ];

    // Statuses in which the order can be deleted (it holds no stock)
    const array DELETABLE_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_CANCELLED,
    ];

    // Statuses in which the raw materials are out of stock
    const array MATERIALS_ISSUED_STATUSES = [
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
    ];

    // Customer order statuses a production order can be linked to (made-to-order)
    const array LINKABLE_ORDER_STATUSES = [
        OrderConstant::STATUS_PENDING,
        OrderConstant::STATUS_CONFIRMED,
        OrderConstant::STATUS_IN_PRODUCTION,
    ];

    const int MAX_ITEMS = 50;

    // A cost line is an amount per unit (copied from the recipe and multiplied by the quantity); an
    // extra cost is one amount for this batch only
    const int COST_PER_UNIT = 1;
    const int COST_EXTRA = 2;

    const array COST_KINDS = [
        self::COST_PER_UNIT => 'Per Unit',
        self::COST_EXTRA => 'Extra',
    ];
}
