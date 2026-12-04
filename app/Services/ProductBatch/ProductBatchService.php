<?php

namespace App\Services\ProductBatch;

use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\ProductBatch;
use App\Repositories\ProductBatch\ProductBatchRepository;
use App\Services\StockMovement\StockMovementService;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

class ProductBatchService
{
    protected ProductBatchRepository $productBatchRepository;
    protected StockMovementService $stockMovementService;

    /**
     * @param ProductBatchRepository $productBatchRepository
     * @param StockMovementService $stockMovementService
     */
    public function __construct(
        ProductBatchRepository $productBatchRepository,
        StockMovementService   $stockMovementService
    )
    {
        $this->productBatchRepository = $productBatchRepository;
        $this->stockMovementService = $stockMovementService;
    }

    /**
     *
     * Summary: Retrieve all product batches with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $search = $search ?? [];
            $search['tenant_id'] = TenantContextHelper::requireTenantId();

            return $this->productBatchRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching product batches-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific product batch by ID
     *
     * @param int $productBatchId
     * @return ProductBatch
     * @throws Exception
     */
    public function show(int $productBatchId): ProductBatch
    {
        try {
            return $this->productBatchRepository->show(
                TenantContextHelper::requireTenantId(),
                $productBatchId
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a product batch-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Merge batches of one variant into a new batch at their weighted cost
     *
     * @param array $mergeData
     * @return ProductBatch
     * @throws Throwable
     */
    public function merge(array $mergeData): ProductBatch
    {
        try {
            $mergedBatch = $this->stockMovementService->mergeBatches(
                $mergeData['product_batch_ids'],
                $mergeData['remarks'] ?? null
            );

            return $this->productBatchRepository->show($mergedBatch->tenant_id, $mergedBatch->id);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while merging product batches-(service): '
            );

            throw $exception;
        }
    }
}
