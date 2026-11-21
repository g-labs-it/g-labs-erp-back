<?php

namespace App\Http\Controllers\V1\ProductionOrder;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductionOrder\StoreProductionMaterialReturnRequest;
use App\Http\Requests\ProductionOrder\StoreProductionOrderRequest;
use App\Http\Requests\ProductionOrder\StoreProductionReceiptRequest;
use App\Http\Requests\ProductionOrder\StoreProductionStepDoneRequest;
use App\Http\Requests\ProductionOrder\UpdateProductionOrderRequest;
use App\Http\Requests\ProductionOrder\UpdateProductionOrderStatusRequest;
use App\Services\ProductionOrder\ProductionOrderService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProductionOrderController extends Controller implements HasMiddleware
{
    protected ProductionOrderService $productionOrderService;

    /**
     * @param ProductionOrderService $productionOrderService
     */
    public function __construct(ProductionOrderService $productionOrderService)
    {
        $this->productionOrderService = $productionOrderService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view production order', only: ['index', 'show']),
            new Middleware('permission:create production order', only: ['store']),
            new Middleware('permission:edit production order', only: ['update']),
            new Middleware('permission:update production order status', only: [
                'updateStatus',
                'receive',
                'destroyReceipt',
                'returnMaterials',
                'markStepDone',
                'undoStepDone',
            ]),
            new Middleware('permission:delete production order', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all production orders with pagination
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
                'product_variant_id',
                'order_id',
                'method',
                'supplier_id',
                'date_from',
                'date_to',
            ]);
            $perPage = $request->input('per_page') ?? null;

            $productionOrders = $this->productionOrderService->index($search, $perPage);

            return $this->successResponse(
                data: $productionOrders,
                message: 'Production orders retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching production orders-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific production order by ID
     *
     * @param int $productionOrderId
     * @return JsonResponse
     */
    public function show(int $productionOrderId): JsonResponse
    {
        try {
            $productionOrder = $this->productionOrderService->show($productionOrderId);

            return $this->successResponse(
                data: $productionOrder,
                message: 'Production order retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a production order-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new production order
     *
     * @param StoreProductionOrderRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreProductionOrderRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for production order', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $productionOrder = $this->productionOrderService->store($request->validated());

            return $this->successResponse(
                data: $productionOrder,
                message: 'Production order created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a production order-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the production order
     *
     * @param UpdateProductionOrderRequest $request
     * @param int $productionOrderId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateProductionOrderRequest $request, int $productionOrderId): JsonResponse
    {
        try {
            Log::info('Update request received for production order: ' . $productionOrderId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $productionOrder = $this->productionOrderService->update($productionOrderId, $request->validated());

            return $this->successResponse(
                data: $productionOrder,
                message: 'Production order updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the production order-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the production order
     *
     * @param int $productionOrderId
     * @return JsonResponse
     * @throws Throwable
     */
    public function destroy(int $productionOrderId): JsonResponse
    {
        try {
            Log::info('Production order delete request received: ' . $productionOrderId);

            $this->productionOrderService->destroy($productionOrderId);

            return $this->successResponse(
                message: 'Production order deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the production order-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the production order status
     *
     * @param UpdateProductionOrderStatusRequest $request
     * @param int $productionOrderId
     * @return JsonResponse
     * @throws Throwable
     */
    public function updateStatus(UpdateProductionOrderStatusRequest $request, int $productionOrderId): JsonResponse
    {
        try {
            Log::info('Update request received for production order status: ' . $productionOrderId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $productionOrder = $this->productionOrderService->updateStatus($productionOrderId, $request->validated());

            return $this->successResponse(
                data: $productionOrder,
                message: 'Production order status updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the production order status-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Receive finished products for a production order in progress
     *
     * @param StoreProductionReceiptRequest $request
     * @param int $productionOrderId
     * @return JsonResponse
     * @throws Throwable
     */
    public function receive(StoreProductionReceiptRequest $request, int $productionOrderId): JsonResponse
    {
        try {
            Log::info('Receive request received for production order: ' . $productionOrderId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $productionOrder = $this->productionOrderService->receive($productionOrderId, $request->validated());

            return $this->successResponse(
                data: $productionOrder,
                message: 'Products received successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while receiving production products-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete a receipt of a production order in progress
     *
     * @param int $productionOrderId
     * @param int $productionReceiptId
     * @return JsonResponse
     * @throws Throwable
     */
    public function destroyReceipt(int $productionOrderId, int $productionReceiptId): JsonResponse
    {
        try {
            Log::info('Production receipt delete request received: ' . $productionReceiptId, [
                'production_order_id' => $productionOrderId,
            ]);

            $productionOrder = $this->productionOrderService->destroyReceipt($productionOrderId, $productionReceiptId);

            return $this->successResponse(
                data: $productionOrder,
                message: 'Receipt deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the production receipt-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Return unused raw materials of a production order to stock
     *
     * @param StoreProductionMaterialReturnRequest $request
     * @param int $productionOrderId
     * @return JsonResponse
     * @throws Throwable
     */
    public function returnMaterials(StoreProductionMaterialReturnRequest $request, int $productionOrderId): JsonResponse
    {
        try {
            Log::info('Material return request received for production order: ' . $productionOrderId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $productionOrder = $this->productionOrderService->returnUnusedMaterials(
                $productionOrderId,
                $request->validated()
            );

            return $this->successResponse(
                data: $productionOrder,
                message: 'Raw materials returned successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while returning unused raw materials-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Mark a supplier's step of a production order done
     *
     * @param StoreProductionStepDoneRequest $request
     * @param int $productionOrderId
     * @param int $productionOrderCostId
     * @return JsonResponse
     * @throws Throwable
     */
    public function markStepDone(
        StoreProductionStepDoneRequest $request,
        int                            $productionOrderId,
        int                            $productionOrderCostId
    ): JsonResponse
    {
        try {
            Log::info('Step done request received for production order: ' . $productionOrderId, [
                'production_order_cost_id' => $productionOrderCostId,
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $productionOrder = $this->productionOrderService->markStepDone(
                $productionOrderId,
                $productionOrderCostId,
                $request->validated()
            );

            return $this->successResponse(
                data: $productionOrder,
                message: 'Step marked done successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while marking a production step done-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Mark a supplier's step of a production order not done again
     *
     * @param int $productionOrderId
     * @param int $productionOrderCostId
     * @return JsonResponse
     * @throws Throwable
     */
    public function undoStepDone(int $productionOrderId, int $productionOrderCostId): JsonResponse
    {
        try {
            Log::info('Step undo request received for production order: ' . $productionOrderId, [
                'production_order_cost_id' => $productionOrderCostId,
            ]);

            $productionOrder = $this->productionOrderService->undoStepDone($productionOrderId, $productionOrderCostId);

            return $this->successResponse(
                data: $productionOrder,
                message: 'Step marked not done successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while undoing a production step-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
