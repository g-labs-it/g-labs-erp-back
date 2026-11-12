<?php

namespace App\Services\PurchasePayment;

use App\Constants\OrderConstant;
use App\Constants\PurchaseConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Repositories\Purchase\PurchaseRepository;
use App\Repositories\PurchasePayment\PurchasePaymentRepository;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class PurchasePaymentService
{
    protected PurchasePaymentRepository $purchasePaymentRepository;
    protected PurchaseRepository $purchaseRepository;

    /**
     * @param PurchasePaymentRepository $purchasePaymentRepository
     * @param PurchaseRepository $purchaseRepository
     */
    public function __construct(
        PurchasePaymentRepository $purchasePaymentRepository,
        PurchaseRepository        $purchaseRepository
    )
    {
        $this->purchasePaymentRepository = $purchasePaymentRepository;
        $this->purchaseRepository = $purchaseRepository;
    }

    /**
     *
     * Summary: Store a new payment to the supplier for a purchase. Only an ordered or received
     * purchase takes payments, and never more than its balance
     *
     * @param int $purchaseId
     * @param array $purchasePaymentData
     * @return PurchasePayment
     * @throws Throwable
     */
    public function store(int $purchaseId, array $purchasePaymentData): PurchasePayment
    {
        try {
            DB::beginTransaction();

            $purchase = $this->purchaseRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                purchaseId: $purchaseId
            );

            if (!in_array($purchase->status, PurchaseConstant::PAYABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'amount' => $purchase->status === PurchaseConstant::STATUS_DRAFT
                        ? 'Mark the purchase ordered or received before recording payments.'
                        : 'A cancelled purchase can\'t take payments.',
                ]);
            }

            $amount = round((float)$purchasePaymentData['amount'], 2);
            $balance = round(
                (float)$purchase->total - $this->purchasePaymentRepository->totalFor($purchase->id),
                2
            );

            if ($amount > $balance) {
                throw ValidationException::withMessages([
                    'amount' => $balance > 0
                        ? 'The amount can\'t be more than the balance of Rs. ' . number_format($balance, 2) . '.'
                        : 'This purchase is already fully paid.',
                ]);
            }

            $purchasePayment = $this->purchasePaymentRepository->store([
                'tenant_id' => $purchase->tenant_id,
                'purchase_id' => $purchase->id,
                'amount' => $amount,
                'payment_method' => $purchasePaymentData['payment_method'],
                'reference' => $purchasePaymentData['reference'] ?? null,
                'description' => $purchasePaymentData['description'] ?? null,
                'paid_at' => $purchasePaymentData['paid_at'],
                'created_by' => Auth::id() ?? null,
            ]);

            $this->syncPaidAmount($purchase);

            DB::commit();

            return $purchasePayment;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating a purchase payment-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the purchase payment
     *
     * @param int $purchaseId
     * @param int $purchasePaymentId
     * @return bool
     * @throws Throwable
     */
    public function destroy(int $purchaseId, int $purchasePaymentId): bool
    {
        try {
            DB::beginTransaction();

            $tenantId = TenantContextHelper::requireTenantId();

            $purchase = $this->purchaseRepository->showForUpdate(
                tenantId: $tenantId,
                purchaseId: $purchaseId
            );

            $purchasePayment = $this->purchasePaymentRepository->show(
                tenantId: $tenantId,
                purchaseId: $purchase->id,
                purchasePaymentId: $purchasePaymentId
            );

            $deleted = $this->purchasePaymentRepository->destroy($purchasePayment);

            $this->syncPaidAmount($purchase);

            DB::commit();

            return $deleted;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while deleting the purchase payment-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Set the purchase's paid amount and payment status from its payments. Runs inside
     * the caller's transaction
     *
     * @param Purchase $purchase
     * @return void
     * @throws Exception
     */
    private function syncPaidAmount(Purchase $purchase): void
    {
        $paidAmount = $this->purchasePaymentRepository->totalFor($purchase->id);

        $this->purchaseRepository->update($purchase, [
            'paid_amount' => $paidAmount,
            'payment_status' => OrderConstant::paymentStatusFor($paidAmount, round((float)$purchase->total, 2)),
            'updated_by' => Auth::id() ?? null,
        ]);
    }
}
