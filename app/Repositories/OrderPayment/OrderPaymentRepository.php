<?php

namespace App\Repositories\OrderPayment;

use App\Helpers\ApiExceptionHelper;
use App\Models\OrderPayment;
use Exception;

class OrderPaymentRepository
{
    /**
     *
     * Summary: Retrieve a payment of an order by ID
     *
     * @param int $tenantId
     * @param int $orderId
     * @param int $orderPaymentId
     * @return OrderPayment
     * @throws Exception
     */
    public function show(int $tenantId, int $orderId, int $orderPaymentId): OrderPayment
    {
        try {
            return OrderPayment::where('tenant_id', '=', $tenantId)
                ->where('order_id', '=', $orderId)
                ->findOrFail($orderPaymentId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an order payment-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new order payment
     *
     * @param array $orderPaymentData
     * @return OrderPayment
     * @throws Exception
     */
    public function store(array $orderPaymentData): OrderPayment
    {
        try {
            $orderPayment = new OrderPayment();
            $orderPayment->tenant_id = $orderPaymentData['tenant_id'];
            $orderPayment->order_id = $orderPaymentData['order_id'];
            $orderPayment->amount = $orderPaymentData['amount'];
            $orderPayment->payment_method = $orderPaymentData['payment_method'];
            $orderPayment->reference = $orderPaymentData['reference'] ?? null;
            $orderPayment->description = $orderPaymentData['description'] ?? null;
            $orderPayment->paid_at = $orderPaymentData['paid_at'];
            $orderPayment->created_by = $orderPaymentData['created_by'];
            $orderPayment->save();

            return $orderPayment;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating an order payment-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the order payment
     *
     * @param OrderPayment $orderPayment
     * @return bool
     * @throws Exception
     */
    public function destroy(OrderPayment $orderPayment): bool
    {
        try {
            return (bool)$orderPayment->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the order payment-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The total paid towards an order, from its payments
     *
     * @param int $orderId
     * @return float
     * @throws Exception
     */
    public function totalFor(int $orderId): float
    {
        try {
            return round((float)OrderPayment::where('order_id', '=', $orderId)->sum('amount'), 2);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while totalling the order payments-(repository): '
            );

            throw $exception;
        }
    }
}
