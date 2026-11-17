<?php

namespace App\Services\Supplier;

use App\Constants\SupplierConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\Supplier;
use App\Repositories\Supplier\SupplierRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SupplierService
{
    protected SupplierRepository $supplierRepository;

    /**
     * @param SupplierRepository $supplierRepository
     */
    public function __construct(SupplierRepository $supplierRepository)
    {
        $this->supplierRepository = $supplierRepository;
    }

    /**
     *
     * Summary: Retrieve all suppliers with pagination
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

            return $this->supplierRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching suppliers-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific supplier by ID
     *
     * @param int $supplierId
     * @return Supplier
     * @throws Exception
     */
    public function show(int $supplierId): Supplier
    {
        try {
            $supplier = $this->supplierRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                supplierId: $supplierId
            );

            $supplier->load(
                'createdBy:id,name',
                'updatedBy:id,name'
            );

            return $supplier;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a supplier-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new supplier
     *
     * @param array $supplierData
     * @return Supplier
     * @throws Exception
     */
    public function store(array $supplierData): Supplier
    {
        try {
            $supplierData['tenant_id'] = TenantContextHelper::requireTenantId();
            $supplierData['is_active'] = $supplierData['is_active'] ?? SupplierConstant::ACTIVE;
            $supplierData['created_by'] = Auth::id() ?? null;

            return $this->supplierRepository->store($supplierData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a supplier-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the supplier
     *
     * @param int $supplierId
     * @param array $supplierData
     * @return Supplier
     * @throws Exception
     */
    public function update(int $supplierId, array $supplierData): Supplier
    {
        try {
            $supplier = $this->supplierRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                supplierId: $supplierId
            );

            $supplierData['updated_by'] = Auth::id() ?? null;

            return $this->supplierRepository->update($supplier, $supplierData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the supplier-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the supplier
     *
     * @param int $supplierId
     * @return bool
     * @throws Exception
     */
    public function destroy(int $supplierId): bool
    {
        try {
            $supplier = $this->supplierRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                supplierId: $supplierId
            );

            return $this->supplierRepository->destroy($supplier);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the supplier-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: A recipe or production step given to a supplier must name one of the tenant's
     * manufacturing suppliers that is active (one already on the document may stay even if it was
     * since deactivated). Which cost types can be given to a supplier is checked by
     * CostTypeService::ensureUsable(). Errors are reported on <field>.<index>.supplier_id
     *
     * @param int $tenantId
     * @param array $costLines
     * @param string $field
     * @param array<int, int> $currentSupplierIds
     * @return void
     * @throws Exception
     */
    public function ensureStepSuppliers(int $tenantId, array $costLines, string $field, array $currentSupplierIds): void
    {
        $checked = [];

        foreach (array_values($costLines) as $index => $costLineData) {
            if (empty($costLineData['supplier_id'])) {
                continue;
            }

            $supplierId = (int)$costLineData['supplier_id'];
            $errorKey = $field . '.' . $index . '.supplier_id';

            if (!array_key_exists($supplierId, $checked)) {
                try {
                    $checked[$supplierId] = $this->supplierRepository->show(
                        tenantId: $tenantId,
                        supplierId: $supplierId
                    );

                } catch (ModelNotFoundException) {
                    $checked[$supplierId] = null;
                }
            }

            $supplier = $checked[$supplierId];

            if (!$supplier) {
                throw ValidationException::withMessages([$errorKey => 'Select a supplier.']);
            }

            if ($supplier->type !== SupplierConstant::TYPE_MANUFACTURING) {
                throw ValidationException::withMessages([
                    $errorKey => $supplier->name . ' is not a manufacturing supplier.',
                ]);
            }

            if (!$supplier->is_active && !in_array($supplierId, $currentSupplierIds, true)) {
                throw ValidationException::withMessages([$errorKey => $supplier->name . ' is inactive.']);
            }
        }
    }
}
