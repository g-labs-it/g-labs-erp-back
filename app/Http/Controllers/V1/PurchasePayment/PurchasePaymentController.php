<?php

namespace App\Http\Controllers\V1\PurchasePayment;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\PurchasePayment\StorePurchasePaymentRequest;
use App\Services\PurchasePayment\PurchasePaymentService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class PurchasePaymentController extends Controller implements HasMiddleware
{
    protected PurchasePaymentService $purchasePaymentService;

    /**
     * @param PurchasePaymentService $purchasePaymentService
     */
    public function __construct(PurchasePaymentService $purchasePaymentService)
    {
        $this->purchasePaymentService = $purchasePaymentService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:create purchase payment', only: ['store']),
            new Middleware('permission:delete purchase payment', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Store a new purchase payment
     *
     * @param StorePurchasePaymentRequest $request
     * @param int $purchaseId
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StorePurchasePaymentRequest $request, int $purchaseId): JsonResponse
    {
        try {
            Log::info('Store request received for purchase payment', [
                'purchase_id' => $purchaseId,
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $purchasePayment = $this->purchasePaymentService->store($purchaseId, $request->validated());

            return $this->successResponse(
                data: $purchasePayment,
                message: 'Purchase payment created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a purchase payment-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the purchase payment
     *
     * @param int $purchaseId
     * @param int $purchasePaymentId
     * @return JsonResponse
     * @throws Throwable
     */
    public function destroy(int $purchaseId, int $purchasePaymentId): JsonResponse
    {
        try {
            Log::info('Purchase payment delete request received: ' . $purchasePaymentId, [
                'purchase_id' => $purchaseId,
            ]);

            $this->purchasePaymentService->destroy($purchaseId, $purchasePaymentId);

            return $this->successResponse(
                message: 'Purchase payment deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the purchase payment-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
