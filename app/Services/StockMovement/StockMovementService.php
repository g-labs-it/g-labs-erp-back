<?php

namespace App\Services\StockMovement;

use App\Constants\StockMovementConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\AverageCostHelper;
use App\Helpers\TenantContextHelper;
use App\Models\StockMovement;
use App\Repositories\ProductVariant\ProductVariantRepository;
use App\Repositories\StockMovement\StockMovementRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class StockMovementService
{
    protected StockMovementRepository $stockMovementRepository;
    protected ProductVariantRepository $productVariantRepository;

    /**
     * @param StockMovementRepository $stockMovementRepository
     * @param ProductVariantRepository $productVariantRepository
     */
    public function __construct(
        StockMovementRepository  $stockMovementRepository,
        ProductVariantRepository $productVariantRepository
    )
    {
        $this->stockMovementRepository = $stockMovementRepository;
        $this->productVariantRepository = $productVariantRepository;
    }

    /**
     *
     * Summary: Retrieve all stock movements with pagination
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

            return $this->stockMovementRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching stock movements-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Record a stock movement
     *
     * @param array $stockMovementData
     * @return StockMovement
     * @throws Throwable
     */
    public function store(array $stockMovementData): StockMovement
    {
        try {
            DB::beginTransaction();

            $productVariant = $this->productVariantRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                productVariantId: $stockMovementData['product_variant_id'],
                withTrashed: !in_array((int)$stockMovementData['type'], StockMovementConstant::MANUAL_TYPES, true)
            );

            $quantity = round((float)$stockMovementData['quantity'], 3);
            $currentStock = (float)$productVariant->stock_quantity;
            $balanceAfter = round($currentStock + $quantity, 3);

            if ($quantity == 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'The quantity must not be zero.',
                ]);
            }

            if ($balanceAfter < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Not enough stock for ' . $productVariant->sku . '. Only '
                        . rtrim(rtrim(number_format($currentStock, 3, '.', ''),
                            '0'), '.') . ' available.',
                ]);
            }

            $currentAverage = (float)$productVariant->average_cost;
            $unitCost = isset($stockMovementData['unit_cost']) && $stockMovementData['unit_cost'] !== ''
                ? round((float)$stockMovementData['unit_cost'], 4)
                : null;

            $this->productVariantRepository->updateStock(
                productVariant: $productVariant,
                stockQuantity: $balanceAfter,
                averageCost: AverageCostHelper::after(
                    currentStock: $currentStock,
                    currentAverage: $currentAverage,
                    quantity: $quantity,
                    unitCost: $unitCost
                )
            );

            $stockMovementData['tenant_id'] = $productVariant->tenant_id;
            $stockMovementData['quantity'] = $quantity;
            $stockMovementData['balance_after'] = $balanceAfter;
            $stockMovementData['unit_cost'] = $unitCost ?? $currentAverage;
            $stockMovementData['created_by'] = Auth::id() ?? null;

            $stockMovement = $this->stockMovementRepository->store($stockMovementData);

            DB::commit();

            return $stockMovement;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating a stock movement-(service): '
            );

            throw $exception;
        }
    }
}
