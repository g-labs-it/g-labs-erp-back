<?php

namespace App\Services\TenantIntegration;

use App\Constants\OrderConstant;
use App\Constants\TenantIntegrationConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\TenantIntegration;
use App\Repositories\TenantIntegration\TenantIntegrationRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class TenantIntegrationService
{
    protected TenantIntegrationRepository $tenantIntegrationRepository;

    /**
     * @param TenantIntegrationRepository $tenantIntegrationRepository
     */
    public function __construct(TenantIntegrationRepository $tenantIntegrationRepository)
    {
        $this->tenantIntegrationRepository = $tenantIntegrationRepository;
    }

    /**
     *
     * Summary: Retrieve all tenant integrations with pagination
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

            return $this->tenantIntegrationRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching tenant integrations-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific tenant integration by ID
     *
     * @param int $tenantIntegrationId
     * @return TenantIntegration
     * @throws Exception
     */
    public function show(int $tenantIntegrationId): TenantIntegration
    {
        try {
            return $this->tenantIntegrationRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                tenantIntegrationId: $tenantIntegrationId
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a tenant integration-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new tenant integration
     *
     * @param array $tenantIntegrationData
     * @return TenantIntegration
     * @throws Exception
     */
    public function store(array $tenantIntegrationData): TenantIntegration
    {
        try {
            $tenantIntegrationData['tenant_id'] = TenantContextHelper::requireTenantId();
            $tenantIntegrationData['settings'] = $tenantIntegrationData['settings'] ?? [];
            $tenantIntegrationData['is_active'] = $tenantIntegrationData['is_active'] ??
                TenantIntegrationConstant::ACTIVE;
            $tenantIntegrationData['created_by'] = Auth::id() ?? null;

            $tenantIntegration = $this->tenantIntegrationRepository->store($tenantIntegrationData);

            $this->clearDeliveryOptionsCache($tenantIntegrationData['tenant_id']);

            return $tenantIntegration;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a tenant integration-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update an integration of the current tenant - a credential left empty keeps its
     * saved value, so the UI never has to show or resend secrets
     *
     * @param int $tenantIntegrationId
     * @param array $tenantIntegrationData
     * @return TenantIntegration
     * @throws Exception
     */
    public function update(int $tenantIntegrationId, array $tenantIntegrationData): TenantIntegration
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();

            $tenantIntegration = $this->tenantIntegrationRepository->show(
                tenantId: $tenantId,
                tenantIntegrationId: $tenantIntegrationId
            );

            $newCredentials = array_filter(
                $tenantIntegrationData['credentials'] ?? [],
                fn($value) => $value !== null && $value !== ''
            );

            $tenantIntegrationData['credentials'] = array_merge(
                $tenantIntegration->credentials ?? [],
                $newCredentials
            );
            $tenantIntegrationData['settings'] = $tenantIntegrationData['settings'] ?? [];
            $tenantIntegrationData['is_active'] = $tenantIntegrationData['is_active'] ??
                TenantIntegrationConstant::ACTIVE;
            $tenantIntegrationData['updated_by'] = Auth::id() ?? null;

            $tenantIntegration = $this->tenantIntegrationRepository->update(
                tenantIntegration: $tenantIntegration,
                tenantIntegrationData: $tenantIntegrationData
            );

            $this->clearDeliveryOptionsCache($tenantId);

            return $tenantIntegration;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the tenant integration-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the tenant integration
     *
     * @param int $tenantIntegrationId
     * @return bool
     * @throws Exception
     */
    public function destroy(int $tenantIntegrationId): bool
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();

            $tenantIntegration = $this->tenantIntegrationRepository->show(
                tenantId: $tenantId,
                tenantIntegrationId: $tenantIntegrationId
            );

            $deleted = $this->tenantIntegrationRepository->destroy($tenantIntegration);

            $this->clearDeliveryOptionsCache($tenantId);

            return $deleted;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the tenant integration-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Clear the delivery option cache
     *
     * @param int $tenantId
     * @return void
     */
    private function clearDeliveryOptionsCache(int $tenantId): void
    {
        Cache::forget(OrderConstant::deliveryOptionsCacheKey($tenantId));
    }
}
