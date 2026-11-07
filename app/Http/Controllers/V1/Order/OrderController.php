<?php

namespace App\Http\Controllers\V1\Order;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Services\Order\OrderService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class OrderController extends Controller implements HasMiddleware
{
    protected OrderService $orderService;

    /**
     * @param OrderService $orderService
     */
    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view order', only: ['index', 'show']),
            new Middleware('permission:create order|edit order', only: ['deliveryOptions']),
            new Middleware('permission:create order', only: ['store']),
            new Middleware('permission:edit order', only: ['update']),
            new Middleware('permission:delete order', only: ['destroy']),
            new Middleware('permission:update order status', only: ['updateStatus', 'bookCourier']),
        ];
    }

    /**
     *
     * Summary: Retrieve all orders with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only([
                'search',
                'status',
                'delivery_method',
                'payment_method',
                'payment_status',
                'customer_id',
                'date_from',
                'date_to',
            ]);
            $perPage = $request->input('per_page') ?? null;

            $orders = $this->orderService->index($search, $perPage);

            return $this->successResponse(
                data: $orders,
                message: 'Orders retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching orders-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific order by ID
     *
     * @param int $orderId
     * @return JsonResponse
     */
    public function show(int $orderId): JsonResponse
    {
        try {
            $order = $this->orderService->show($orderId);

            return $this->successResponse(
                data: $order,
                message: 'Order retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an order-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new order
     *
     * @param StoreOrderRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for order', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $order = $this->orderService->store($request->validated());

            return $this->successResponse(
                data: $order,
                message: 'Order created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating an order-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the order
     *
     * @param UpdateOrderRequest $request
     * @param int $orderId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateOrderRequest $request, int $orderId): JsonResponse
    {
        try {
            Log::info('Update request received for order: ' . $orderId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $order = $this->orderService->update($orderId, $request->validated());

            return $this->successResponse(
                data: $order,
                message: 'Order updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the order-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the order
     *
     * @param int $orderId
     * @return JsonResponse
     * @throws Throwable
     */
    public function destroy(int $orderId): JsonResponse
    {
        try {
            Log::info('Order delete request received: ' . $orderId);

            $this->orderService->destroy($orderId);

            return $this->successResponse(
                message: 'Order deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the order-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the order status
     *
     * @param UpdateOrderStatusRequest $request
     * @param int $orderId
     * @return JsonResponse
     * @throws Throwable
     */
    public function updateStatus(UpdateOrderStatusRequest $request, int $orderId): JsonResponse
    {
        try {
            Log::info('Update request received for order status: ' . $orderId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $order = $this->orderService->updateStatus($orderId, $request->validated());

            return $this->successResponse(
                data: $order,
                message: 'Order status updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the order status-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve the delivery methods for the order form, with the courier fee rates
     *
     * @return JsonResponse
     */
    public function deliveryOptions(): JsonResponse
    {
        try {
            $deliveryOptions = $this->orderService->deliveryOptions();

            return $this->successResponse(
                data: $deliveryOptions,
                message: 'Delivery options retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching delivery options-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Book the order with the courier
     *
     * @param int $orderId
     * @return JsonResponse
     * @throws Throwable
     */
    public function bookCourier(int $orderId): JsonResponse
    {
        try {
            Log::info('Courier booking request received for order: ' . $orderId);

            $order = $this->orderService->bookCourier($orderId);

            return $this->successResponse(
                data: $order,
                message: 'Order booked with the courier successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while booking the order with the courier-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
