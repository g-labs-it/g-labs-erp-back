<?php

namespace App\Http\Controllers\V1\StockMovement;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\StockMovement\StoreStockMovementRequest;
use App\Services\StockMovement\StockMovementService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class StockMovementController extends Controller implements HasMiddleware
{
    protected StockMovementService $stockMovementService;

    /**
     * @param StockMovementService $stockMovementService
     */
    public function __construct(StockMovementService $stockMovementService)
    {
        $this->stockMovementService = $stockMovementService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view stock movement', only: ['index']),
            new Middleware('permission:create stock movement', only: ['store']),
        ];
    }

    /**
     *
     * Summary: Retrieve all stock movements with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['product_variant_id', 'product_batch_id', 'type']);
            $perPage = $request->input('per_page') ?? null;

            $stockMovements = $this->stockMovementService->index($search, $perPage);

            return $this->successResponse(
                data: $stockMovements,
                message: 'Stock movements retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching stock movements-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Record a stock movement
     *
     * @param StoreStockMovementRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreStockMovementRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for stock movement', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $stockMovement = $this->stockMovementService->store($request->validated());

            return $this->successResponse(
                data: $stockMovement,
                message: 'Stock updated successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a stock movement-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
