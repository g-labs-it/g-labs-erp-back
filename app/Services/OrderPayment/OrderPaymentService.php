<?php

namespace App\Services\OrderPayment;

use App\Constants\OrderConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Repositories\Order\OrderRepository;
use App\Repositories\OrderPayment\OrderPaymentRepository;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderPaymentService
{
    protected OrderPaymentRepository $orderPaymentRepository;
    protected OrderRepository $orderRepository;

    /**
     * @param OrderPaymentRepository $orderPaymentRepository
     * @param OrderRepository $orderRepository
     */
    public function __construct(
        OrderPaymentRepository $orderPaymentRepository,
        OrderRepository        $orderRepository
    )
    {
        $this->orderPaymentRepository = $orderPaymentRepository;
        $this->orderRepository = $orderRepository;
    }

    /**
     *
     * Summary: Store a new order payment
     *
     * @param int $orderId
     * @param array $orderPaymentData
     * @return OrderPayment
     * @throws Throwable
     */
    public function store(int $orderId, array $orderPaymentData): OrderPayment
    {
        try {
            DB::beginTransaction();

            $order = $this->orderRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                orderId: $orderId
            );

            if (in_array($order->status, OrderConstant::PAYMENT_CLOSED_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'amount' => 'A ' . strtolower($order->status_label) . ' order can\'t take payments.',
                ]);
            }

            $this->ensureNotBookedForCod($order);

            $amount = round((float)$orderPaymentData['amount'], 2);
            $balance = round(
                (float)$order->total - $this->orderPaymentRepository->totalFor($order->id),
                2
            );

            if ($amount > $balance) {
                throw ValidationException::withMessages([
                    'amount' => $balance > 0
                        ? 'The amount can\'t be more than the balance of Rs. ' . number_format($balance, 2) . '.'
                        : 'This order is already fully paid.',
                ]);
            }

            $orderPayment = $this->orderPaymentRepository->store([
                'tenant_id' => $order->tenant_id,
                'order_id' => $order->id,
                'amount' => $amount,
                'payment_method' => $orderPaymentData['payment_method'],
                'reference' => $orderPaymentData['reference'] ?? null,
                'description' => $orderPaymentData['description'] ?? null,
                'paid_at' => $orderPaymentData['paid_at'],
                'created_by' => Auth::id() ?? null,
            ]);

            $this->syncPaidAmount($order);

            DB::commit();

            return $orderPayment;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating an order payment-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the order payment
     *
     * @param int $orderId
     * @param int $orderPaymentId
     * @return bool
     * @throws Throwable
     */
    public function destroy(int $orderId, int $orderPaymentId): bool
    {
        try {
            DB::beginTransaction();

            $tenantId = TenantContextHelper::requireTenantId();

            $order = $this->orderRepository->showForUpdate(
                tenantId: $tenantId,
                orderId: $orderId
            );

            $this->ensureNotBookedForCod($order);

            $orderPayment = $this->orderPaymentRepository->show(
                tenantId: $tenantId,
                orderId: $order->id,
                orderPaymentId: $orderPaymentId
            );

            $deleted = $this->orderPaymentRepository->destroy($orderPayment);

            $this->syncPaidAmount($order);

            DB::commit();

            return $deleted;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while deleting the order payment-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: A COD order booked with the courier has its collect amount fixed at booking, and
     * the courier isn't told about later changes, so its payments can no longer be added or deleted
     *
     * @param Order $order
     * @return void
     * @throws ValidationException
     */
    private function ensureNotBookedForCod(Order $order): void
    {
        if ($order->payment_method === OrderConstant::PAYMENT_METHOD_COD && $order->courier_waybill) {
            throw ValidationException::withMessages([
                'amount' => 'This order is booked with '
                    . (OrderConstant::DELIVERY_METHODS[$order->delivery_method] ?? 'the courier')
                    . ' to collect Rs. ' . number_format((float)$order->cod_amount, 2)
                    . ' on delivery, so its payments can\'t be changed after booking.',
            ]);
        }
    }

    /**
     *
     * Summary: Set the order's paid amount, COD amount (what the courier still collects) and
     * payment status from its payments. Runs inside the caller's transaction
     *
     * @param Order $order
     * @return void
     * @throws Exception
     */
    private function syncPaidAmount(Order $order): void
    {
        $total = round((float)$order->total, 2);
        $paidAmount = $this->orderPaymentRepository->totalFor($order->id);
        $isCod = $order->payment_method === OrderConstant::PAYMENT_METHOD_COD;

        $this->orderRepository->update($order, [
            'paid_amount' => $paidAmount,
            'cod_amount' => $isCod ? max(0, round($total - $paidAmount, 2)) : 0,
            'payment_status' => OrderConstant::paymentStatusFor($paidAmount, $total),
            'updated_by' => Auth::id() ?? null,
        ]);
    }
}
