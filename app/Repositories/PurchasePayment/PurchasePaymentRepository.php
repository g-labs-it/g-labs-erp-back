<?php

namespace App\Repositories\PurchasePayment;

use App\Helpers\ApiExceptionHelper;
use App\Models\PurchasePayment;
use Exception;

class PurchasePaymentRepository
{
    /**
     *
     * Summary: Retrieve a payment of a purchase by ID
     *
     * @param int $tenantId
     * @param int $purchaseId
     * @param int $purchasePaymentId
     * @return PurchasePayment
     * @throws Exception
     */
    public function show(int $tenantId, int $purchaseId, int $purchasePaymentId): PurchasePayment
    {
        try {
            return PurchasePayment::where('tenant_id', '=', $tenantId)
                ->where('purchase_id', '=', $purchaseId)
                ->findOrFail($purchasePaymentId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a purchase payment-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new purchase payment
     *
     * @param array $purchasePaymentData
     * @return PurchasePayment
     * @throws Exception
     */
    public function store(array $purchasePaymentData): PurchasePayment
    {
        try {
            $purchasePayment = new PurchasePayment();
            $purchasePayment->tenant_id = $purchasePaymentData['tenant_id'];
            $purchasePayment->purchase_id = $purchasePaymentData['purchase_id'];
            $purchasePayment->amount = $purchasePaymentData['amount'];
            $purchasePayment->payment_method = $purchasePaymentData['payment_method'];
            $purchasePayment->reference = $purchasePaymentData['reference'] ?? null;
            $purchasePayment->description = $purchasePaymentData['description'] ?? null;
            $purchasePayment->paid_at = $purchasePaymentData['paid_at'];
            $purchasePayment->created_by = $purchasePaymentData['created_by'];
            $purchasePayment->save();

            return $purchasePayment;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a purchase payment-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the purchase payment
     *
     * @param PurchasePayment $purchasePayment
     * @return bool
     * @throws Exception
     */
    public function destroy(PurchasePayment $purchasePayment): bool
    {
        try {
            return (bool)$purchasePayment->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the purchase payment-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The total paid towards a purchase, from its payments
     *
     * @param int $purchaseId
     * @return float
     * @throws Exception
     */
    public function totalFor(int $purchaseId): float
    {
        try {
            return round((float)PurchasePayment::where('purchase_id', '=', $purchaseId)->sum('amount'), 2);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while totalling the purchase payments-(repository): '
            );

            throw $exception;
        }
    }
}
