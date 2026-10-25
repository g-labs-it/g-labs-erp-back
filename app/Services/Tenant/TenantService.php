<?php

namespace App\Services\Tenant;

use App\Constants\TenantConstant;
use App\Constants\UserConstant;
use App\Helpers\ApiExceptionHelper;
use App\Models\Tenant;
use App\Repositories\Tenant\TenantRepository;
use App\Services\User\UserService;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class TenantService
{
    protected TenantRepository $tenantRepository;
    protected UserService $userService;

    /**
     * @param TenantRepository $tenantRepository
     * @param UserService $userService
     */
    public function __construct(TenantRepository $tenantRepository, UserService $userService)
    {
        $this->tenantRepository = $tenantRepository;
        $this->userService = $userService;
    }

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
            return $this->tenantRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching tenants-(service): '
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
            return $this->tenantRepository->show($tenantId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a tenant-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new tenant together with its owner user
     *
     * @param array $tenantData
     * @return Tenant
     * @throws Throwable
     */
    public function store(array $tenantData): Tenant
    {
        try {
            if (isset($tenantData['logo']) && $tenantData['logo'] instanceof UploadedFile) {
                $tenantData['logo'] = $tenantData['logo']->store('tenant/logo', 'public');
            }

            $tenantData['slug'] = $this->generateUniqueSlug($tenantData['name']);
            $tenantData['status'] = $tenantData['status'] ?? TenantConstant::STATUS_PENDING;
            $tenantData['created_by'] = Auth::id() ?? null;

            DB::beginTransaction();

            $tenant = $this->tenantRepository->store($tenantData);

            $this->userService->store([
                'tenant_id' => $tenant->id,
                'name' => $tenantData['owner_name'],
                'email' => $tenantData['owner_email'],
                'phone' => $tenantData['owner_phone'],
                'address' => $tenantData['address'] ?? null,
                'password' => $tenantData['password'],
                'profile_picture' => $tenantData['profile_picture'] ?? null,
                'status' => UserConstant::STATUS_APPROVED,
                'role' => UserConstant::OWNER,
            ]);

            DB::commit();

            $tenant->load(
                'owner:id,tenant_id,name,email,phone,profile_picture',
                'createdBy:id,name',
                'updatedBy:id,name'
            );

            return $tenant;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating a tenant-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the tenant and its owner user
     *
     * @param int $tenantId
     * @param array $tenantData
     * @return Tenant
     * @throws Throwable
     */
    public function update(int $tenantId, array $tenantData): Tenant
    {
        try {
            $tenantData['status'] = $tenantData['status'] ?? TenantConstant::STATUS_ACTIVE;
            $tenantData['updated_by'] = Auth::id() ?? null;

            $tenant = $this->tenantRepository->show($tenantId);

            if (isset($tenantData['remove_logo']) && $tenantData['remove_logo'] == 1) {
                if ($tenant->logo) {
                    Storage::disk('public')->delete($tenant->logo);
                }

                $tenantData['logo'] = null;

            } elseif (isset($tenantData['logo']) && $tenantData['logo'] instanceof UploadedFile) {
                if ($tenant->logo) {
                    Storage::disk('public')->delete($tenant->logo);
                }

                $tenantData['logo'] = $tenantData['logo']->store('tenant/logo', 'public');

            } else {
                $tenantData['logo'] = $tenant->logo;
            }

            DB::beginTransaction();

            $tenant = $this->tenantRepository->update($tenant, $tenantData);

            $owner = $tenant->owner()->first();

            if ($owner) {
                $this->userService->update($owner->id, [
                    'name' => $tenantData['owner_name'],
                    'email' => $tenantData['owner_email'],
                    'phone' => $tenantData['owner_phone'],
                    'profile_picture' => $tenantData['profile_picture'] ?? null,
                    'status' => $owner->status,
                    'role' => UserConstant::OWNER,
                ]);
            }

            DB::commit();

            $tenant->load(
                'owner:id,tenant_id,name,email,phone,profile_picture',
                'createdBy:id,name',
                'updatedBy:id,name'
            );

            return $tenant;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while updating the tenant-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the tenant
     *
     * @param int $tenantId
     * @return bool
     * @throws Exception
     */
    public function destroy(int $tenantId): bool
    {
        try {
            $tenant = $this->tenantRepository->show($tenantId);

            return $this->tenantRepository->destroy($tenant);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the tenant-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Build a slug from the tenant name, suffixed with a counter if it's already taken
     *
     * @param string $name
     * @return string
     */
    private function generateUniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 2;

        while (Tenant::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
