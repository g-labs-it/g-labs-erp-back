<?php

namespace App\Services\RawMaterialMovement;

use App\Constants\RawMaterialMovementConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\AverageCostHelper;
use App\Helpers\TenantContextHelper;
use App\Models\RawMaterialMovement;
use App\Repositories\RawMaterial\RawMaterialRepository;
use App\Repositories\RawMaterialMovement\RawMaterialMovementRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class RawMaterialMovementService
{
    protected RawMaterialMovementRepository $rawMaterialMovementRepository;
    protected RawMaterialRepository $rawMaterialRepository;

    /**
     * @param RawMaterialMovementRepository $rawMaterialMovementRepository
     * @param RawMaterialRepository $rawMaterialRepository
     */
    public function __construct(
        RawMaterialMovementRepository $rawMaterialMovementRepository,
        RawMaterialRepository         $rawMaterialRepository
    )
    {
        $this->rawMaterialMovementRepository = $rawMaterialMovementRepository;
        $this->rawMaterialRepository = $rawMaterialRepository;
    }

    /**
     *
     * Summary: Retrieve all raw material movements with pagination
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

            return $this->rawMaterialMovementRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching raw material movements-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new raw material movement
     *
     * @param array $rawMaterialMovementData
     * @return RawMaterialMovement
     * @throws Throwable
     */
    public function store(array $rawMaterialMovementData): RawMaterialMovement
    {
        try {
            DB::beginTransaction();

            $rawMaterial = $this->rawMaterialRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                rawMaterialId: $rawMaterialMovementData['raw_material_id'],
                withTrashed: !in_array(
                    (int)$rawMaterialMovementData['type'],
                    RawMaterialMovementConstant::MANUAL_TYPES,
                    true
                )
            );

            $quantity = round((float)$rawMaterialMovementData['quantity'], 3);
            $currentStock = (float)$rawMaterial->stock_quantity;
            $balanceAfter = round($currentStock + $quantity, 3);

            if ($quantity == 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'The quantity must not be zero.',
                ]);
            }

            if ($balanceAfter < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Not enough stock for ' . $rawMaterial->code . '. Only '
                        . rtrim(rtrim(number_format($currentStock, 3, '.', ''),
                            '0'), '.') . ' available.',
                ]);
            }

            $currentAverage = (float)$rawMaterial->average_cost;
            $unitCost = isset($rawMaterialMovementData['unit_cost']) && $rawMaterialMovementData['unit_cost'] !== ''
                ? round((float)$rawMaterialMovementData['unit_cost'], 4)
                : null;

            $this->rawMaterialRepository->updateStock(
                rawMaterial: $rawMaterial,
                stockQuantity: $balanceAfter,
                averageCost: AverageCostHelper::after(
                    currentStock: $currentStock,
                    currentAverage: $currentAverage,
                    quantity: $quantity,
                    unitCost: $unitCost
                )
            );

            $rawMaterialMovementData['tenant_id'] = $rawMaterial->tenant_id;
            $rawMaterialMovementData['quantity'] = $quantity;
            $rawMaterialMovementData['balance_after'] = $balanceAfter;
            $rawMaterialMovementData['unit_cost'] = $unitCost ?? $currentAverage;
            $rawMaterialMovementData['created_by'] = Auth::id() ?? null;

            $rawMaterialMovement = $this->rawMaterialMovementRepository->store($rawMaterialMovementData);

            DB::commit();

            return $rawMaterialMovement;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating a raw material movement-(service): '
            );

            throw $exception;
        }
    }
}
