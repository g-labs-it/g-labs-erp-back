<?php

namespace App\Services\RawMaterial;

use App\Constants\RawMaterialConstant;
use App\Constants\RawMaterialMovementConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\RawMaterial;
use App\Repositories\RawMaterial\RawMaterialRepository;
use App\Repositories\Recipe\RecipeRepository;
use App\Services\RawMaterialMovement\RawMaterialMovementService;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class RawMaterialService
{
    protected RawMaterialRepository $rawMaterialRepository;
    protected RawMaterialMovementService $rawMaterialMovementService;
    protected RecipeRepository $recipeRepository;

    /**
     * @param RawMaterialRepository $rawMaterialRepository
     * @param RawMaterialMovementService $rawMaterialMovementService
     * @param RecipeRepository $recipeRepository
     */
    public function __construct(
        RawMaterialRepository      $rawMaterialRepository,
        RawMaterialMovementService $rawMaterialMovementService,
        RecipeRepository           $recipeRepository
    )
    {
        $this->rawMaterialRepository = $rawMaterialRepository;
        $this->rawMaterialMovementService = $rawMaterialMovementService;
        $this->recipeRepository = $recipeRepository;
    }

    /**
     *
     * Summary: Retrieve all raw materials with pagination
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

            return $this->rawMaterialRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching raw materials-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific raw material by ID
     *
     * @param int $rawMaterialId
     * @return RawMaterial
     * @throws Exception
     */
    public function show(int $rawMaterialId): RawMaterial
    {
        try {
            return $this->rawMaterialRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                rawMaterialId: $rawMaterialId
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a raw material-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new raw material
     *
     * @param array $rawMaterialData
     * @return RawMaterial
     * @throws Throwable
     */
    public function store(array $rawMaterialData): RawMaterial
    {
        try {
            DB::beginTransaction();

            $rawMaterialData['tenant_id'] = TenantContextHelper::requireTenantId();
            $rawMaterialData['is_active'] = $rawMaterialData['is_active'] ?? RawMaterialConstant::ACTIVE;
            $rawMaterialData['created_by'] = Auth::id() ?? null;

            $rawMaterial = $this->rawMaterialRepository->store($rawMaterialData);

            if (!empty($rawMaterialData['opening_stock']) && (float)$rawMaterialData['opening_stock'] > 0) {
                $this->rawMaterialMovementService->store([
                    'raw_material_id' => $rawMaterial->id,
                    'type' => RawMaterialMovementConstant::TYPE_OPENING,
                    'quantity' => $rawMaterialData['opening_stock'],
                    'unit_cost' => $rawMaterialData['opening_cost'] ?? null,
                    'remarks' => 'Opening stock',
                ]);

                $rawMaterial->refresh();
            }

            DB::commit();

            return $rawMaterial;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating a raw material-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the raw material
     *
     * @param int $rawMaterialId
     * @param array $rawMaterialData
     * @return RawMaterial
     * @throws Exception
     */
    public function update(int $rawMaterialId, array $rawMaterialData): RawMaterial
    {
        try {
            $rawMaterial = $this->rawMaterialRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                rawMaterialId: $rawMaterialId
            );

            $rawMaterialData['updated_by'] = Auth::id() ?? null;

            return $this->rawMaterialRepository->update($rawMaterial, $rawMaterialData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the raw material-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the raw material
     *
     * @param int $rawMaterialId
     * @return bool
     * @throws Throwable
     */
    public function destroy(int $rawMaterialId): bool
    {
        try {
            DB::beginTransaction();

            $rawMaterial = $this->rawMaterialRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                rawMaterialId: $rawMaterialId
            );

            if ((float)$rawMaterial->stock_quantity != 0) {
                throw ValidationException::withMessages([
                    'stock_quantity' => $rawMaterial->name . ' still has stock. Adjust its stock to zero before '
                        . 'deleting it.',
                ]);
            }

            $recipeCount = $this->recipeRepository->countUsingRawMaterial($rawMaterial->id);

            if ($recipeCount > 0) {
                throw ValidationException::withMessages([
                    'recipes' => $rawMaterial->name . ' is used in ' . $recipeCount
                        . ($recipeCount === 1 ? ' recipe' : ' recipes') . '. Remove it from them before deleting it.',
                ]);
            }

            $deleted = $this->rawMaterialRepository->destroy($rawMaterial);

            DB::commit();

            return $deleted;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while deleting the raw material-(service): '
            );

            throw $exception;
        }
    }
}
