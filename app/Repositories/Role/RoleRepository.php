<?php

namespace App\Repositories\Role;

use App\Constants\UserConstant;
use App\Helpers\ApiExceptionHelper;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Role;

class RoleRepository
{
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
            $query = Role::query()->with('permissions')->where('name', '!=', UserConstant::SUPER_ADMIN)
                ->orderBy('id', 'DESC');

            if ($search) {
                if (isset($search['search']) && $search['search'] != null) {
                    $query->where('name', 'like', '%' . $search['search'] . '%');
                }
            }

            if ($perPage === null) {
                return $query->get();
            }

            return $query->paginate($perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching roles-(repository): '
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
            return Role::with('permissions')->findOrFail($roleId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a role-(repository): '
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
     * @throws Exception
     */
    public function store(array $roleData): Role
    {
        try {
            $role = new Role();
            $role->name = $roleData['name'];
            $role->guard_name = $roleData['guard_name'];
            $role->save();

            return $role;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a role-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the role
     *
     * @param Role $role
     * @param array $roleData
     * @return Role
     * @throws Exception
     */
    public function update(Role $role, array $roleData): Role
    {
        try {
            $role->name = $roleData['name'];
            $role->save();

            return $role;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the role-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the role
     *
     * @param Role $role
     * @return bool
     * @throws Exception
     */
    public function destroy(Role $role): bool
    {
        try {
            return (bool)$role->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the role-(repository): '
            );

            throw $exception;
        }
    }
}
