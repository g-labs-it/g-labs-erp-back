<?php

namespace App\Repositories\SupplierBillPayment;

use App\Helpers\ApiExceptionHelper;
use App\Models\SupplierBillPayment;
use Exception;

class SupplierBillPaymentRepository
{
    /**
     *
     * Summary: Retrieve a payment of a supplier bill by ID
     *
     * @param int $tenantId
     * @param int $supplierBillId
     * @param int $supplierBillPaymentId
     * @return SupplierBillPayment
     * @throws Exception
     */
    public function show(int $tenantId, int $supplierBillId, int $supplierBillPaymentId): SupplierBillPayment
    {
        try {
            return SupplierBillPayment::where('tenant_id', '=', $tenantId)
                ->where('supplier_bill_id', '=', $supplierBillId)
                ->findOrFail($supplierBillPaymentId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a supplier bill payment-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new supplier bill payment
     *
     * @param array $supplierBillPaymentData
     * @return SupplierBillPayment
     * @throws Exception
     */
    public function store(array $supplierBillPaymentData): SupplierBillPayment
    {
        try {
            $supplierBillPayment = new SupplierBillPayment();
            $supplierBillPayment->tenant_id = $supplierBillPaymentData['tenant_id'];
            $supplierBillPayment->supplier_bill_id = $supplierBillPaymentData['supplier_bill_id'];
            $supplierBillPayment->amount = $supplierBillPaymentData['amount'];
            $supplierBillPayment->payment_method = $supplierBillPaymentData['payment_method'];
            $supplierBillPayment->reference = $supplierBillPaymentData['reference'] ?? null;
            $supplierBillPayment->description = $supplierBillPaymentData['description'] ?? null;
            $supplierBillPayment->paid_at = $supplierBillPaymentData['paid_at'];
            $supplierBillPayment->created_by = $supplierBillPaymentData['created_by'];
            $supplierBillPayment->save();

            return $supplierBillPayment;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a supplier bill payment-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the supplier bill payment
     *
     * @param SupplierBillPayment $supplierBillPayment
     * @return bool
     * @throws Exception
     */
    public function destroy(SupplierBillPayment $supplierBillPayment): bool
    {
        try {
            return (bool)$supplierBillPayment->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the supplier bill payment-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The total paid towards a supplier bill, from its payments
     *
     * @param int $supplierBillId
     * @return float
     * @throws Exception
     */
    public function totalFor(int $supplierBillId): float
    {
        try {
            return round((float)SupplierBillPayment::where('supplier_bill_id', '=', $supplierBillId)->sum('amount'), 2);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while totalling the supplier bill payments-(repository): '
            );

            throw $exception;
        }
    }
}
