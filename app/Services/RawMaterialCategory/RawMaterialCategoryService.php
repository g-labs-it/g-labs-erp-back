<?php

namespace App\Services\RawMaterialCategory;

use App\Constants\RawMaterialCategoryConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\RawMaterialCategory;
use App\Repositories\RawMaterialCategory\RawMaterialCategoryRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class RawMaterialCategoryService
{
    protected RawMaterialCategoryRepository $rawMaterialCategoryRepository;

    /**
     * @param RawMaterialCategoryRepository $rawMaterialCategoryRepository
     */
    public function __construct(RawMaterialCategoryRepository $rawMaterialCategoryRepository)
    {
        $this->rawMaterialCategoryRepository = $rawMaterialCategoryRepository;
    }

    /**
     *
     * Summary: Retrieve all raw material categories with pagination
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

            return $this->rawMaterialCategoryRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching raw material categories-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific raw material category by ID
     *
     * @param int $rawMaterialCategoryId
     * @return RawMaterialCategory
     * @throws Exception
     */
    public function show(int $rawMaterialCategoryId): RawMaterialCategory
    {
        try {
            return $this->rawMaterialCategoryRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                rawMaterialCategoryId: $rawMaterialCategoryId
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a raw material category-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new raw material category
     *
     * @param array $rawMaterialCategoryData
     * @return RawMaterialCategory
     * @throws Exception
     */
    public function store(array $rawMaterialCategoryData): RawMaterialCategory
    {
        try {
            $rawMaterialCategoryData['tenant_id'] = TenantContextHelper::requireTenantId();
            $rawMaterialCategoryData['name'] = trim($rawMaterialCategoryData['name']);
            $rawMaterialCategoryData['is_active'] = $rawMaterialCategoryData['is_active'] ??
                RawMaterialCategoryConstant::ACTIVE;
            $rawMaterialCategoryData['created_by'] = Auth::id() ?? null;

            return $this->rawMaterialCategoryRepository->store($rawMaterialCategoryData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a raw material category-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the raw material category
     *
     * @param int $rawMaterialCategoryId
     * @param array $rawMaterialCategoryData
     * @return RawMaterialCategory
     * @throws Exception
     */
    public function update(int $rawMaterialCategoryId, array $rawMaterialCategoryData): RawMaterialCategory
    {
        try {
            $rawMaterialCategory = $this->rawMaterialCategoryRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                rawMaterialCategoryId: $rawMaterialCategoryId
            );

            $rawMaterialCategoryData['name'] = trim($rawMaterialCategoryData['name']);
            $rawMaterialCategoryData['updated_by'] = Auth::id() ?? null;

            return $this->rawMaterialCategoryRepository->update($rawMaterialCategory, $rawMaterialCategoryData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the raw material category-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the raw material category
     *
     * @param int $rawMaterialCategoryId
     * @return bool
     * @throws Exception
     */
    public function destroy(int $rawMaterialCategoryId): bool
    {
        try {
            $rawMaterialCategory = $this->rawMaterialCategoryRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                rawMaterialCategoryId: $rawMaterialCategoryId
            );

            $rawMaterialCount = $this->rawMaterialCategoryRepository->countRawMaterialsUsing($rawMaterialCategory->id);

            if ($rawMaterialCount > 0) {
                throw ValidationException::withMessages([
                    'raw_materials' => $rawMaterialCategory->name . ' has ' . $rawMaterialCount
                        . ($rawMaterialCount === 1 ? ' raw material. Move it' : ' raw materials. Move them')
                        . ' to another category or mark the category inactive instead.',
                ]);
            }

            return $this->rawMaterialCategoryRepository->destroy($rawMaterialCategory);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the raw material category-(service): '
            );

            throw $exception;
        }
    }
}
