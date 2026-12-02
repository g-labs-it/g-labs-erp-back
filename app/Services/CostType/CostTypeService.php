<?php

namespace App\Services\CostType;

use App\Constants\CostTypeConstant;
use App\Constants\ProductionOrderConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\CostType;
use App\Repositories\CostType\CostTypeRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CostTypeService
{
    protected CostTypeRepository $costTypeRepository;

    /**
     * @param CostTypeRepository $costTypeRepository
     */
    public function __construct(CostTypeRepository $costTypeRepository)
    {
        $this->costTypeRepository = $costTypeRepository;
    }

    /**
     *
     * Summary: Retrieve all cost types with pagination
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

            return $this->costTypeRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching cost types-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific cost type by ID
     *
     * @param int $costTypeId
     * @return CostType
     * @throws Exception
     */
    public function show(int $costTypeId): CostType
    {
        try {
            return $this->costTypeRepository->show(
                TenantContextHelper::requireTenantId(),
                $costTypeId
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a cost type-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new cost type
     *
     * @param array $costTypeData
     * @return CostType
     * @throws Exception
     */
    public function store(array $costTypeData): CostType
    {
        try {
            $costTypeData['tenant_id'] = TenantContextHelper::requireTenantId();
            $costTypeData['name'] = trim($costTypeData['name']);
            $costTypeData['is_active'] = $costTypeData['is_active'] ?? CostTypeConstant::ACTIVE;
            $costTypeData['created_by'] = Auth::id() ?? null;

            return $this->costTypeRepository->store($costTypeData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a cost type-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the cost type
     *
     * @param int $costTypeId
     * @param array $costTypeData
     * @return CostType
     * @throws Exception
     */
    public function update(int $costTypeId, array $costTypeData): CostType
    {
        try {
            $costType = $this->costTypeRepository->show(
                TenantContextHelper::requireTenantId(),
                $costTypeId
            );

            $costTypeData['name'] = trim($costTypeData['name']);
            $costTypeData['is_active'] = $costTypeData['is_active'] ?? CostTypeConstant::ACTIVE;
            $costTypeData['updated_by'] = Auth::id() ?? null;

            return $this->costTypeRepository->update($costType, $costTypeData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the cost type-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the cost type
     *
     * @param int $costTypeId
     * @return bool
     * @throws Exception
     */
    public function destroy(int $costTypeId): bool
    {
        try {
            $costType = $this->costTypeRepository->show(
                TenantContextHelper::requireTenantId(),
                $costTypeId
            );

            $recipeCount = $this->costTypeRepository->countRecipesUsing($costType->id);

            if ($recipeCount > 0) {
                throw ValidationException::withMessages([
                    'recipes' => $costType->name . ' is used in ' . $recipeCount
                        . ($recipeCount === 1 ? ' recipe' : ' recipes') . '. Remove it from them, or mark it inactive.',
                ]);
            }

            return $this->costTypeRepository->destroy($costType);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the cost type-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Every step must use one of the tenant's cost types (step types) that hasn't been
     * deleted (an inactive one can still be used), and a salaried step can't be given to a supplier.
     * Errors are reported on <field>.<index>.cost_type_id / .type
     *
     * @param int $tenantId
     * @param array $costLines
     * @param string $field
     * @return void
     * @throws Exception
     */
    public function ensureUsable(int $tenantId, array $costLines, string $field): void
    {
        $costLines = array_values($costLines);

        $costTypes = $this->costTypeRepository->findMany(
            $tenantId,
            array_column($costLines, 'cost_type_id')
        )->keyBy('id');

        foreach ($costLines as $index => $costLineData) {
            if (!empty($costLineData['locked'])) {
                continue;
            }

            $costType = $costTypes->get((int)$costLineData['cost_type_id']);

            if (!$costType) {
                throw ValidationException::withMessages([
                    $field . '.' . $index . '.cost_type_id' => 'Select a cost type.',
                ]);
            }

            if ($costType->trashed()) {
                throw ValidationException::withMessages([
                    $field . '.' . $index . '.cost_type_id' => $costType->name . ' has been deleted. Remove it.',
                ]);
            }

            if (!empty($costLineData['supplier_id'])
                && (int)($costLineData['type'] ?? 0) === ProductionOrderConstant::COST_SALARY) {
                throw ValidationException::withMessages([
                    $field . '.' . $index . '.type' => 'Salary is only for in-house steps. '
                        . 'Choose per unit or per batch for a supplier.',
                ]);
            }
        }
    }
}
