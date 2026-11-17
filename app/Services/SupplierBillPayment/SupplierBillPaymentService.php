<?php

namespace App\Services\SupplierBillPayment;

use App\Constants\OrderConstant;
use App\Constants\SupplierBillConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\SupplierBill;
use App\Models\SupplierBillPayment;
use App\Repositories\SupplierBill\SupplierBillRepository;
use App\Repositories\SupplierBillPayment\SupplierBillPaymentRepository;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class SupplierBillPaymentService
{
    protected SupplierBillPaymentRepository $supplierBillPaymentRepository;
    protected SupplierBillRepository $supplierBillRepository;

    /**
     * @param SupplierBillPaymentRepository $supplierBillPaymentRepository
     * @param SupplierBillRepository $supplierBillRepository
     */
    public function __construct(
        SupplierBillPaymentRepository $supplierBillPaymentRepository,
        SupplierBillRepository        $supplierBillRepository
    )
    {
        $this->supplierBillPaymentRepository = $supplierBillPaymentRepository;
        $this->supplierBillRepository = $supplierBillRepository;
    }

    /**
     *
     * Summary: Store a new supplier bill payment
     *
     * @param int $supplierBillId
     * @param array $supplierBillPaymentData
     * @return SupplierBillPayment
     * @throws Throwable
     */
    public function store(int $supplierBillId, array $supplierBillPaymentData): SupplierBillPayment
    {
        try {
            DB::beginTransaction();

            $supplierBill = $this->supplierBillRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                supplierBillId: $supplierBillId
            );

            if ($supplierBill->status !== SupplierBillConstant::STATUS_ACTIVE) {
                throw ValidationException::withMessages([
                    'amount' => 'A cancelled bill can\'t take payments.',
                ]);
            }

            $amount = round((float)$supplierBillPaymentData['amount'], 2);
            $balance = round(
                (float)$supplierBill->total - $this->supplierBillPaymentRepository->totalFor($supplierBill->id),
                2
            );

            if ($amount > $balance) {
                throw ValidationException::withMessages([
                    'amount' => $balance > 0
                        ? 'The amount can\'t be more than the balance of Rs. ' . number_format($balance, 2) . '.'
                        : 'This bill is already fully paid.',
                ]);
            }

            $supplierBillPayment = $this->supplierBillPaymentRepository->store([
                'tenant_id' => $supplierBill->tenant_id,
                'supplier_bill_id' => $supplierBill->id,
                'amount' => $amount,
                'payment_method' => $supplierBillPaymentData['payment_method'],
                'reference' => $supplierBillPaymentData['reference'] ?? null,
                'description' => $supplierBillPaymentData['description'] ?? null,
                'paid_at' => $supplierBillPaymentData['paid_at'],
                'created_by' => Auth::id() ?? null,
            ]);

            $this->syncPaidAmount($supplierBill);

            DB::commit();

            return $supplierBillPayment;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating a supplier bill payment-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the supplier bill payment
     *
     * @param int $supplierBillId
     * @param int $supplierBillPaymentId
     * @return bool
     * @throws Throwable
     */
    public function destroy(int $supplierBillId, int $supplierBillPaymentId): bool
    {
        try {
            DB::beginTransaction();

            $tenantId = TenantContextHelper::requireTenantId();

            $supplierBill = $this->supplierBillRepository->showForUpdate(
                tenantId: $tenantId,
                supplierBillId: $supplierBillId
            );

            $supplierBillPayment = $this->supplierBillPaymentRepository->show(
                tenantId: $tenantId,
                supplierBillId: $supplierBill->id,
                supplierBillPaymentId: $supplierBillPaymentId
            );

            $deleted = $this->supplierBillPaymentRepository->destroy($supplierBillPayment);

            $this->syncPaidAmount($supplierBill);

            DB::commit();

            return $deleted;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while deleting the supplier bill payment-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Set the bill's paid amount and payment status from its payments. Runs inside
     * the caller's transaction
     *
     * @param SupplierBill $supplierBill
     * @return void
     * @throws Exception
     */
    private function syncPaidAmount(SupplierBill $supplierBill): void
    {
        $paidAmount = $this->supplierBillPaymentRepository->totalFor($supplierBill->id);

        $this->supplierBillRepository->update($supplierBill, [
            'paid_amount' => $paidAmount,
            'payment_status' => OrderConstant::paymentStatusFor($paidAmount, round((float)$supplierBill->total, 2)),
            'updated_by' => Auth::id() ?? null,
        ]);
    }
}
