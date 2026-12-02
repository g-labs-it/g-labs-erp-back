<?php

namespace App\Repositories\Customization;

use App\Helpers\ApiExceptionHelper;
use App\Models\Customization;
use App\Models\OrderItem;
use App\Models\QuotationItem;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CustomizationRepository
{
    /**
     *
     * Summary: Retrieve all customizations with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = Customization::with([
                'createdBy:id,name',
                'updatedBy:id,name',
            ])->orderBy('name');

            if ($search) {
                foreach ($search as $filterKey => $filterValue) {
                    if ($filterValue === null || $filterValue === '') {
                        continue;
                    }

                    switch ($filterKey) {
                        case 'tenant_id':
                            $query->where('tenant_id', '=', $filterValue);
                            break;

                        case 'is_active':
                            $query->where('is_active', '=', $filterValue);
                            break;

                        case 'charge_type':
                            $query->where('charge_type', '=', $filterValue);
                            break;

                        case 'search':
                            $query->where('name', 'LIKE', '%' . $filterValue . '%');
                            break;
                    }
                }
            }

            if ($perPage === null) {
                return $query->get();
            }

            return $query->paginate($perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching customizations-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific customization by ID
     *
     * @param int $tenantId
     * @param int $customizationId
     * @return Customization
     * @throws Exception
     */
    public function show(int $tenantId, int $customizationId): Customization
    {
        try {
            return Customization::where('tenant_id', '=', $tenantId)->findOrFail($customizationId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a customization-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new customization
     *
     * @param array $customizationData
     * @return Customization
     * @throws Exception
     */
    public function store(array $customizationData): Customization
    {
        try {
            $customization = new Customization();
            $customization->tenant_id = $customizationData['tenant_id'];
            $customization->name = $customizationData['name'];
            $customization->charge_type = $customizationData['charge_type'];
            $customization->price = $customizationData['price'] ?? null;
            $customization->cost = $customizationData['cost'] ?? null;
            $customization->remarks = $customizationData['remarks'] ?? null;
            $customization->is_active = $customizationData['is_active'];
            $customization->created_by = $customizationData['created_by'];
            $customization->save();

            return $customization;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a customization-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the customization
     *
     * @param Customization $customization
     * @param array $customizationData
     * @return Customization
     * @throws Exception
     */
    public function update(Customization $customization, array $customizationData): Customization
    {
        try {
            $customization->name = $customizationData['name'];
            $customization->charge_type = $customizationData['charge_type'];
            $customization->price = $customizationData['price'] ?? null;
            $customization->cost = $customizationData['cost'] ?? null;
            $customization->remarks = $customizationData['remarks'] ?? null;
            $customization->is_active = $customizationData['is_active'];
            $customization->updated_by = $customizationData['updated_by'];
            $customization->save();

            return $customization;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the customization-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the customization
     *
     * @param Customization $customization
     * @return bool
     * @throws Exception
     */
    public function destroy(Customization $customization): bool
    {
        try {
            return (bool)$customization->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the customization-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve several customizations of a tenant by ID, deleted ones included
     *
     * @param int $tenantId
     * @param array $customizationIds
     * @return Collection
     * @throws Exception
     */
    public function findMany(int $tenantId, array $customizationIds): Collection
    {
        try {
            return Customization::withTrashed()
                ->where('tenant_id', '=', $tenantId)
                ->whereIn('id', $customizationIds)
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching customizations-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Replace a quotation or order line's customizations with the given rows
     *
     * @param OrderItem|QuotationItem $item
     * @param array $customizationRows
     * @return void
     * @throws Exception
     */
    public function replaceLines(OrderItem|QuotationItem $item, array $customizationRows): void
    {
        try {
            $item->customizations()->delete();
            $item->customizations()->createMany($customizationRows);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while saving line customizations-(repository): '
            );

            throw $exception;
        }
    }
}
