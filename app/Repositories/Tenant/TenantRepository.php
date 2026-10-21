<?php

namespace App\Repositories\Tenant;

use App\Helpers\ApiExceptionHelper;
use App\Models\Tenant;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class TenantRepository
{
    /**
     *
     * Summary: Retrieve all tenants with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = Tenant::with([
                'owner:id,tenant_id,name,email,phone',
                'createdBy:id,name', 'updatedBy:id,name',
            ])->orderBy('id', 'DESC');

            if ($search) {
                foreach ($search as $filterKey => $filterValue) {
                    if ($filterValue === null || $filterValue === '') {
                        continue;
                    }

                    switch ($filterKey) {
                        case 'subscription_plan':
                            $query->where('subscription_plan', '=', $filterValue);
                            break;

                        case 'status':
                            $query->where('status', '=', $filterValue);
                            break;

                        case 'search':
                            $query->where(function ($q) use ($filterValue) {
                                $q->where('code', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhere('name', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhere('email', 'like', '%' . $filterValue . '%')
                                    ->orWhere('phone', 'like', '%' . $filterValue . '%');
                            });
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
                message: 'An error occurred while fetching tenants-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific tenant by ID
     *
     * @param int $tenantId
     * @return Tenant|null
     * @throws Exception
     */
    public function show(int $tenantId): Tenant|null
    {
        try {
            return Tenant::with([
                'owner:id,tenant_id,name,email,phone,profile_picture',
                'createdBy:id,name',
                'updatedBy:id,name',
            ])->findOrFail($tenantId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a tenant-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new tenant
     *
     * @param array $tenantData
     * @return Tenant
     * @throws Exception
     */
    public function store(array $tenantData): Tenant
    {
        try {
            $tenant = new Tenant();
            $tenant->slug = $tenantData['slug'];
            $tenant->name = $tenantData['name'];
            $tenant->email = $tenantData['email'] ?? null;
            $tenant->phone = $tenantData['phone'];
            $tenant->logo = $tenantData['logo'] ?? null;
            $tenant->city = $tenantData['city'] ?? null;
            $tenant->address = $tenantData['address'] ?? null;
            $tenant->subscription_plan = $tenantData['subscription_plan'];
            $tenant->status = $tenantData['status'];
            $tenant->remarks = $tenantData['remarks'] ?? null;
            $tenant->created_by = $tenantData['created_by'];
            $tenant->save();

            return $tenant;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a tenant-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the tenant
     *
     * @param Tenant $tenant
     * @param array $tenantData
     * @return Tenant
     * @throws Exception
     */
    public function update(Tenant $tenant, array $tenantData): Tenant
    {
        try {
            $tenant->name = $tenantData['name'];
            $tenant->email = $tenantData['email'] ?? null;
            $tenant->phone = $tenantData['phone'];
            $tenant->logo = $tenantData['logo'];
            $tenant->city = $tenantData['city'] ?? null;
            $tenant->address = $tenantData['address'] ?? null;
            $tenant->subscription_plan = $tenantData['subscription_plan'];
            $tenant->status = $tenantData['status'];
            $tenant->remarks = $tenantData['remarks'] ?? null;
            $tenant->updated_by = $tenantData['updated_by'];
            $tenant->save();

            return $tenant;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the tenant-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the tenant
     *
     * @param Tenant $tenant
     * @return bool
     * @throws Exception
     */
    public function destroy(Tenant $tenant): bool
    {
        try {
            return (bool)$tenant->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the tenant-(repository): '
            );

            throw $exception;
        }
    }
}
