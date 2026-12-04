<?php

namespace App\Http\Controllers\V1\ProductBatch;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductBatch\MergeProductBatchRequest;
use App\Services\ProductBatch\ProductBatchService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProductBatchController extends Controller implements HasMiddleware
{
    protected ProductBatchService $productBatchService;

    /**
     * @param ProductBatchService $productBatchService
     */
    public function __construct(ProductBatchService $productBatchService)
    {
        $this->productBatchService = $productBatchService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view stock movement', only: ['index', 'show']),
            new Middleware('permission:create stock movement', only: ['merge']),
        ];
    }

    /**
     *
     * Summary: Retrieve all product batches with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['product_variant_id', 'status', 'search']);
            $perPage = $request->input('per_page') ?? null;

            $productBatches = $this->productBatchService->index($search, $perPage);

            return $this->successResponse(
                data: $productBatches,
                message: 'Product batches retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching product batches-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific product batch by ID
     *
     * @param int $productBatchId
     * @return JsonResponse
     */
    public function show(int $productBatchId): JsonResponse
    {
        try {
            $productBatch = $this->productBatchService->show($productBatchId);

            return $this->successResponse(
                data: $productBatch,
                message: 'Product batch retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a product batch-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Merge batches of one variant into a new batch
     *
     * @param MergeProductBatchRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function merge(MergeProductBatchRequest $request): JsonResponse
    {
        try {
            Log::info('Merge request received for product batches', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $productBatch = $this->productBatchService->merge($request->validated());

            return $this->successResponse(
                data: $productBatch,
                message: 'Batches merged successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while merging product batches-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
