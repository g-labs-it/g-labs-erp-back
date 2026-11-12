<?php

namespace App\Http\Controllers\V1\Purchase;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchase\StorePurchaseRequest;
use App\Http\Requests\Purchase\UpdatePurchaseRequest;
use App\Http\Requests\Purchase\UpdatePurchaseStatusRequest;
use App\Services\Purchase\PurchaseService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class PurchaseController extends Controller implements HasMiddleware
{
    protected PurchaseService $purchaseService;

    /**
     * @param PurchaseService $purchaseService
     */
    public function __construct(PurchaseService $purchaseService)
    {
        $this->purchaseService = $purchaseService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view purchase', only: ['index', 'show']),
            new Middleware('permission:create purchase', only: ['store']),
            new Middleware('permission:edit purchase', only: ['update']),
            new Middleware('permission:update purchase status', only: ['updateStatus']),
            new Middleware('permission:delete purchase', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all purchases with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'status', 'supplier_id', 'payment_status', 'date_from', 'date_to']);
            $perPage = $request->input('per_page') ?? null;

            $purchases = $this->purchaseService->index($search, $perPage);

            return $this->successResponse(
                data: $purchases,
                message: 'Purchases retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching purchases-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific purchase by ID
     *
     * @param int $purchaseId
     * @return JsonResponse
     */
    public function show(int $purchaseId): JsonResponse
    {
        try {
            $purchase = $this->purchaseService->show($purchaseId);

            return $this->successResponse(
                data: $purchase,
                message: 'Purchase retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a purchase-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new purchase
     *
     * @param StorePurchaseRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StorePurchaseRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for purchase', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $purchase = $this->purchaseService->store($request->validated());

            return $this->successResponse(
                data: $purchase,
                message: 'Purchase created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a purchase-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the purchase
     *
     * @param UpdatePurchaseRequest $request
     * @param int $purchaseId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdatePurchaseRequest $request, int $purchaseId): JsonResponse
    {
        try {
            Log::info('Update request received for purchase: ' . $purchaseId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $purchase = $this->purchaseService->update($purchaseId, $request->validated());

            return $this->successResponse(
                data: $purchase,
                message: 'Purchase updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the purchase-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the purchase
     *
     * @param int $purchaseId
     * @return JsonResponse
     * @throws Throwable
     */
    public function destroy(int $purchaseId): JsonResponse
    {
        try {
            Log::info('Purchase delete request received: ' . $purchaseId);

            $this->purchaseService->destroy($purchaseId);

            return $this->successResponse(
                message: 'Purchase deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the purchase-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the purchase status
     *
     * @param UpdatePurchaseStatusRequest $request
     * @param int $purchaseId
     * @return JsonResponse
     * @throws Throwable
     */
    public function updateStatus(UpdatePurchaseStatusRequest $request, int $purchaseId): JsonResponse
    {
        try {
            Log::info('Update request received for purchase status: ' . $purchaseId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $purchase = $this->purchaseService->updateStatus($purchaseId, $request->validated());

            return $this->successResponse(
                data: $purchase,
                message: 'Purchase status updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the purchase status-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
