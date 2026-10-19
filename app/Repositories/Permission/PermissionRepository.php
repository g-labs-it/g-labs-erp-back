<?php

namespace App\Repositories\Permission;

use App\Helpers\ApiExceptionHelper;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Permission;

class PermissionRepository
{
    /**
     *
     * Summary: Retrieve all permissions with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = Permission::query()->orderBy('id', 'DESC');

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
                message: 'An error occurred while fetching permissions-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific permission by ID
     *
     * @param int $permissionId
     * @return Permission|null
     * @throws Exception
     */
    public function show(int $permissionId): Permission|null
    {
        try {
            return Permission::findOrFail($permissionId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a permission-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new permission
     *
     * @param array $permissionData
     * @return Permission
     * @throws Exception
     */
    public function store(array $permissionData): Permission
    {
        try {
            $permission = new Permission();
            $permission->name = $permissionData['name'];
            $permission->guard_name = $permissionData['guard_name'];
            $permission->save();

            return $permission;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a permission-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the permission
     *
     * @param Permission $permission
     * @param array $permissionData
     * @return Permission
     * @throws Exception
     */
    public function update(Permission $permission, array $permissionData): Permission
    {
        try {
            $permission->name = $permissionData['name'];
            $permission->save();

            return $permission;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the permission-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the permission
     *
     * @param Permission $permission
     * @return bool
     * @throws Exception
     */
    public function destroy(Permission $permission): bool
    {
        try {
            return (bool)$permission->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the permission-(repository): '
            );

            throw $exception;
        }
    }
}
