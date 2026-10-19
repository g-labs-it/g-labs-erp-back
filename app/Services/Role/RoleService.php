<?php

namespace App\Services\Role;

use App\Helpers\ApiExceptionHelper;
use App\Repositories\Role\RoleRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Throwable;

class RoleService
{
    protected RoleRepository $roleRepository;

    /**
     * @param RoleRepository $roleRepository
     */
    public function __construct(RoleRepository $roleRepository)
    {
        $this->roleRepository = $roleRepository;
    }

    /**
     *
     * Summary: Retrieve all roles with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            return $this->roleRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching roles-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific role by ID
     *
     * @param int $roleId
     * @return Role|null
     * @throws Exception
     */
    public function show(int $roleId): Role|null
    {
        try {
            return $this->roleRepository->show($roleId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a role-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new role
     *
     * @param array $roleData
     * @return Role
     * @throws Throwable
     */
    public function store(array $roleData): Role
    {
        try {
            $roleData['guard_name'] = $roleData['guard_name'] ?? 'web';

            DB::beginTransaction();

            $role = $this->roleRepository->store($roleData);

            if (isset($roleData['permissions']) && is_array($roleData['permissions'])) {
                $role->syncPermissions($roleData['permissions']);
            }

            $role->load('permissions');

            DB::commit();

            return $role;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating a role-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the role
     *
     * @param int $roleId
     * @param array $roleData
     * @return Role
     * @throws Throwable
     */
    public function update(int $roleId, array $roleData): Role
    {
        try {
            DB::beginTransaction();

            $role = $this->roleRepository->show($roleId);

            $this->roleRepository->update($role, $roleData);

            if (isset($roleData['permissions']) && is_array($roleData['permissions'])) {
                $role->syncPermissions($roleData['permissions']);
            }

            $role->load('permissions');

            DB::commit();

            return $role;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while updating the role-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the role
     *
     * @param int $roleId
     * @return bool
     * @throws Exception
     */
    public function destroy(int $roleId): bool
    {
        try {
            $role = $this->roleRepository->show($roleId);

            return $this->roleRepository->destroy($role);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the role-(service): '
            );

            throw $exception;
        }
    }
}
