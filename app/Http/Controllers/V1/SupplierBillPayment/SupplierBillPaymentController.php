<?php

namespace App\Http\Controllers\V1\SupplierBillPayment;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierBillPayment\StoreSupplierBillPaymentRequest;
use App\Services\SupplierBillPayment\SupplierBillPaymentService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class SupplierBillPaymentController extends Controller implements HasMiddleware
{
    protected SupplierBillPaymentService $supplierBillPaymentService;

    /**
     * @param SupplierBillPaymentService $supplierBillPaymentService
     */
    public function __construct(SupplierBillPaymentService $supplierBillPaymentService)
    {
        $this->supplierBillPaymentService = $supplierBillPaymentService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:create supplier bill payment', only: ['store']),
            new Middleware('permission:delete supplier bill payment', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Store a new supplier bill payment
     *
     * @param StoreSupplierBillPaymentRequest $request
     * @param int $supplierBillId
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreSupplierBillPaymentRequest $request, int $supplierBillId): JsonResponse
    {
        try {
            Log::info('Store request received for supplier bill payment', [
                'supplier_bill_id' => $supplierBillId,
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $supplierBillPayment = $this->supplierBillPaymentService->store($supplierBillId, $request->validated());

            return $this->successResponse(
                data: $supplierBillPayment,
                message: 'Payment created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a supplier bill payment-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the supplier bill payment
     *
     * @param int $supplierBillId
     * @param int $supplierBillPaymentId
     * @return JsonResponse
     * @throws Throwable
     */
    public function destroy(int $supplierBillId, int $supplierBillPaymentId): JsonResponse
    {
        try {
            Log::info('Payment delete request received: ' . $supplierBillPaymentId, [
                'supplier_bill_id' => $supplierBillId,
            ]);

            $this->supplierBillPaymentService->destroy($supplierBillId, $supplierBillPaymentId);

            return $this->successResponse(
                message: 'Payment deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the supplier bill payment-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
