<?php

namespace App\Http\Controllers\V1\OrderPayment;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\OrderPayment\StoreOrderPaymentRequest;
use App\Services\OrderPayment\OrderPaymentService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class OrderPaymentController extends Controller implements HasMiddleware
{
    protected OrderPaymentService $orderPaymentService;

    /**
     * @param OrderPaymentService $orderPaymentService
     */
    public function __construct(OrderPaymentService $orderPaymentService)
    {
        $this->orderPaymentService = $orderPaymentService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:create order payment', only: ['store']),
            new Middleware('permission:delete order payment', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Store a new order payment
     *
     * @param StoreOrderPaymentRequest $request
     * @param int $orderId
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreOrderPaymentRequest $request, int $orderId): JsonResponse
    {
        try {
            Log::info('Store request received for order payment', [
                'order_id' => $orderId,
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $orderPayment = $this->orderPaymentService->store($orderId, $request->validated());

            return $this->successResponse(
                data: $orderPayment,
                message: 'Order payment created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating an order payment-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the order payment
     *
     * @param int $orderId
     * @param int $orderPaymentId
     * @return JsonResponse
     * @throws Throwable
     */
    public function destroy(int $orderId, int $orderPaymentId): JsonResponse
    {
        try {
            Log::info('Order payment delete request received: ' . $orderPaymentId, [
                'order_id' => $orderId,
            ]);

            $this->orderPaymentService->destroy($orderId, $orderPaymentId);

            return $this->successResponse(
                message: 'Order payment deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the order payment-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
