<?php

namespace App\Constants;

class OrderConstant
{
    const string CODE_PREFIX = 'ORD';

    const int STATUS_PENDING = 1;
    const int STATUS_CONFIRMED = 2;
    const int STATUS_IN_PRODUCTION = 3;
    const int STATUS_READY_TO_DISPATCH = 4;
    const int STATUS_DISPATCHED = 5;
    const int STATUS_DELIVERED = 6;
    const int STATUS_CANCELLED = 7;
    const int STATUS_RETURNED = 8;

    const array STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_CONFIRMED => 'Confirmed',
        self::STATUS_IN_PRODUCTION => 'In Production',
        self::STATUS_READY_TO_DISPATCH => 'Ready to Dispatch',
        self::STATUS_DISPATCHED => 'Dispatched',
        self::STATUS_DELIVERED => 'Delivered',
        self::STATUS_CANCELLED => 'Cancelled',
        self::STATUS_RETURNED => 'Returned',
    ];

    // Where an order may move next; cancelled and returned are final. A confirmed order that
    // needs nothing made (ready stock) can go straight to ready to dispatch.
    const array TRANSITIONS = [
        self::STATUS_PENDING => [self::STATUS_CONFIRMED, self::STATUS_CANCELLED],
        self::STATUS_CONFIRMED => [self::STATUS_IN_PRODUCTION, self::STATUS_READY_TO_DISPATCH, self::STATUS_CANCELLED],
        self::STATUS_IN_PRODUCTION => [self::STATUS_READY_TO_DISPATCH, self::STATUS_CANCELLED],
        self::STATUS_READY_TO_DISPATCH => [self::STATUS_DISPATCHED, self::STATUS_CANCELLED],
        self::STATUS_DISPATCHED => [self::STATUS_DELIVERED, self::STATUS_RETURNED],
        self::STATUS_DELIVERED => [self::STATUS_RETURNED],
        self::STATUS_CANCELLED => [],
        self::STATUS_RETURNED => [],
    ];

    // An order in one of these statuses has taken its items out of stock
    const array STOCK_HOLDING_STATUSES = [
        self::STATUS_CONFIRMED,
        self::STATUS_IN_PRODUCTION,
        self::STATUS_READY_TO_DISPATCH,
        self::STATUS_DISPATCHED,
        self::STATUS_DELIVERED,
    ];

    const array CREATE_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
    ];

    // In production too, so a customer can still change quantities while it's being made
    const array EDITABLE_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_IN_PRODUCTION,
    ];

    const array DELETABLE_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CANCELLED,
    ];

    const int DELIVERY_METHOD_FARDAR = 1;
    const int DELIVERY_METHOD_PICKUP = 2;

    const array DELIVERY_METHODS = [
        self::DELIVERY_METHOD_FARDAR => 'Fardar Express',
        self::DELIVERY_METHOD_PICKUP => 'Store Pickup',
    ];

    // Statuses in which a courier order can be booked with the courier: once it is confirmed,
    // so the waybill can go on the label, up to when it is handed over
    const array COURIER_BOOKABLE_STATUSES = [
        self::STATUS_CONFIRMED,
        self::STATUS_IN_PRODUCTION,
        self::STATUS_READY_TO_DISPATCH,
    ];

    // Statuses a courier order can only move to once it is booked with the courier (has a waybill).
    // Returned is left out so a return is never blocked.
    const array COURIER_BOOKING_REQUIRED_STATUSES = [
        self::STATUS_READY_TO_DISPATCH,
        self::STATUS_DISPATCHED,
        self::STATUS_DELIVERED,
    ];

    // Delivery methods that send the order through a courier (and so need an address)
    const array COURIER_DELIVERY_METHODS = [
        self::DELIVERY_METHOD_FARDAR,
    ];

    // Delivery options are cached per tenant until the tenant's integrations change,
    // with a day's expiry in case the table is changed some other way
    const int DELIVERY_OPTIONS_CACHE_SECONDS = 86400;

    // The most orders whose courier labels print in one PDF (four labels to an A4 page)
    const int LABELS_MAX_PER_PRINT = 200;

    // Statuses in which an order takes no more payments
    const array PAYMENT_CLOSED_STATUSES = [
        self::STATUS_CANCELLED,
        self::STATUS_RETURNED,
    ];

    const int PAYMENT_METHOD_COD = 1;
    const int PAYMENT_METHOD_PREPAID = 2;

    const array PAYMENT_METHODS = [
        self::PAYMENT_METHOD_COD => 'Cash on Delivery',
        self::PAYMENT_METHOD_PREPAID => 'Prepaid',
    ];

    const int PAYMENT_STATUS_UNPAID = 1;
    const int PAYMENT_STATUS_PARTIAL = 2;
    const int PAYMENT_STATUS_PAID = 3;

    const array PAYMENT_STATUSES = [
        self::PAYMENT_STATUS_UNPAID => 'Unpaid',
        self::PAYMENT_STATUS_PARTIAL => 'Partially Paid',
        self::PAYMENT_STATUS_PAID => 'Paid',
    ];

    /**
     *
     * Summary: The payment status for what has been paid towards the order total
     *
     * @param float $paidAmount
     * @param float $total
     * @return int
     */
    public static function paymentStatusFor(float $paidAmount, float $total): int
    {
        if ($paidAmount >= $total) {
            return self::PAYMENT_STATUS_PAID;
        }

        return $paidAmount > 0 ? self::PAYMENT_STATUS_PARTIAL : self::PAYMENT_STATUS_UNPAID;
    }

    /**
     *
     * Summary: The cache key for a tenant's delivery options
     *
     * @param int $tenantId
     * @return string
     */
    public static function deliveryOptionsCacheKey(int $tenantId): string
    {
        return 'tenant:' . $tenantId . ':delivery-options';
    }

    /**
     *
     * Summary: Where an order may move next. An order the customer collects skips the courier,
     * so once it is ready it goes straight to delivered (collected) instead of dispatched.
     *
     * @param int $status
     * @param int $deliveryMethod
     * @return array<int, int>
     */
    public static function transitionsFor(int $status, int $deliveryMethod): array
    {
        $transitions = self::TRANSITIONS[$status] ?? [];

        if ($deliveryMethod === self::DELIVERY_METHOD_PICKUP && $status === self::STATUS_READY_TO_DISPATCH) {
            $transitions = array_map(
                fn($nextStatus) => $nextStatus === self::STATUS_DISPATCHED ? self::STATUS_DELIVERED : $nextStatus,
                $transitions
            );
        }

        return $transitions;
    }

    const int PRICE_TYPE_RETAIL = 1;
    const int PRICE_TYPE_WHOLESALE = 2;

    const array PRICE_TYPES = [
        self::PRICE_TYPE_RETAIL => 'Retail',
        self::PRICE_TYPE_WHOLESALE => 'Wholesale',
    ];

    const int DISCOUNT_TYPE_AMOUNT = 1;
    const int DISCOUNT_TYPE_PERCENTAGE = 2;

    const array DISCOUNT_TYPES = [
        self::DISCOUNT_TYPE_AMOUNT => 'Amount',
        self::DISCOUNT_TYPE_PERCENTAGE => 'Percentage',
    ];
}
