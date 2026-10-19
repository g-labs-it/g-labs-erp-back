<?php

namespace App\Services\Permission;

use App\Helpers\ApiExceptionHelper;
use App\Repositories\Permission\PermissionRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Permission;

class PermissionService
{
    protected PermissionRepository $permissionRepository;

    /**
     * @param PermissionRepository $permissionRepository
     */
    public function __construct(PermissionRepository $permissionRepository)
    {
        $this->permissionRepository = $permissionRepository;
    }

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
            return $this->permissionRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching permissions-(service): '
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
            return $this->permissionRepository->show($permissionId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a permission-(service): '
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
            $permissionData['guard_name'] = $permissionData['guard_name'] ?? 'web';

            return $this->permissionRepository->store($permissionData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a permission-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the permission
     *
     * @param int $permissionId
     * @param array $permissionData
     * @return Permission
     * @throws Exception
     */
    public function update(int $permissionId, array $permissionData): Permission
    {
        try {
            $permission = $this->permissionRepository->show($permissionId);

            return $this->permissionRepository->update($permission, $permissionData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the permission-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the permission
     *
     * @param int $permissionId
     * @return bool
     * @throws Exception
     */
    public function destroy(int $permissionId): bool
    {
        try {
            $permission = $this->permissionRepository->show($permissionId);

            return $this->permissionRepository->destroy($permission);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the permission-(service): '
            );

            throw $exception;
        }
    }
}
