<?php

namespace App\Repositories\TenantIntegration;

use App\Constants\TenantIntegrationConstant;
use App\Helpers\ApiExceptionHelper;
use App\Models\TenantIntegration;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class TenantIntegrationRepository
{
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
            $query = TenantIntegration::with([
                'createdBy:id,name',
                'updatedBy:id,name',
            ])->orderBy('id', 'DESC');

            if ($search) {
                foreach ($search as $filterKey => $filterValue) {
                    if ($filterValue === null || $filterValue === '') {
                        continue;
                    }

                    switch ($filterKey) {
                        case 'tenant_id':
                            $query->where('tenant_id', '=', $filterValue);
                            break;

                        case 'provider':
                            $query->where('provider', '=', $filterValue);
                            break;

                        case 'is_active':
                            $query->where('is_active', '=', $filterValue);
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
                message: 'An error occurred while fetching tenant integrations-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific tenant integration by ID
     *
     * @param int $tenantId
     * @param int $tenantIntegrationId
     * @return TenantIntegration
     * @throws Exception
     */
    public function show(int $tenantId, int $tenantIntegrationId): TenantIntegration
    {
        try {
            return TenantIntegration::with([
                'createdBy:id,name',
                'updatedBy:id,name',
            ])->where('tenant_id', '=', $tenantId)->findOrFail($tenantIntegrationId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a tenant integration-(repository): '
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
            $tenantIntegration = new TenantIntegration();
            $tenantIntegration->tenant_id = $tenantIntegrationData['tenant_id'];
            $tenantIntegration->provider = $tenantIntegrationData['provider'];
            $tenantIntegration->credentials = $tenantIntegrationData['credentials'];
            $tenantIntegration->settings = $tenantIntegrationData['settings'];
            $tenantIntegration->is_active = $tenantIntegrationData['is_active'];
            $tenantIntegration->created_by = $tenantIntegrationData['created_by'];
            $tenantIntegration->save();

            return $tenantIntegration;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a tenant integration-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the tenant integration
     *
     * @param TenantIntegration $tenantIntegration
     * @param array $tenantIntegrationData
     * @return TenantIntegration
     * @throws Exception
     */
    public function update(TenantIntegration $tenantIntegration, array $tenantIntegrationData): TenantIntegration
    {
        try {
            $tenantIntegration->credentials = $tenantIntegrationData['credentials'];
            $tenantIntegration->settings = $tenantIntegrationData['settings'];
            $tenantIntegration->is_active = $tenantIntegrationData['is_active'];
            $tenantIntegration->updated_by = $tenantIntegrationData['updated_by'];
            $tenantIntegration->save();

            return $tenantIntegration;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the tenant integration-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the tenant integration
     *
     * @param TenantIntegration $tenantIntegration
     * @return bool
     * @throws Exception
     */
    public function destroy(TenantIntegration $tenantIntegration): bool
    {
        try {
            return (bool)$tenantIntegration->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the tenant integration-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve the tenant's active integration for a provider, if it has one
     *
     * @param int $tenantId
     * @param string $provider
     * @return TenantIntegration|null
     * @throws Exception
     */
    public function findActiveByProvider(int $tenantId, string $provider): TenantIntegration|null
    {
        try {
            return TenantIntegration::where('tenant_id', '=', $tenantId)
                ->where('provider', '=', $provider)
                ->where('is_active', '=', TenantIntegrationConstant::ACTIVE)
                ->first();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an active tenant integration-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve the active WhatsApp Cloud integration of the business that owns a WhatsApp
     * phone number ID (Meta's webhook says which number was messaged), if there is one
     *
     * @param string $phoneNumberId
     * @return TenantIntegration|null
     * @throws Exception
     */
    public function findActiveWhatsappByPhoneNumberId(string $phoneNumberId): TenantIntegration|null
    {
        try {
            return TenantIntegration::where('provider', '=', TenantIntegrationConstant::PROVIDER_WHATSAPP_CLOUD)
                ->where('is_active', '=', TenantIntegrationConstant::ACTIVE)
                ->where('settings->phone_number_id', '=', $phoneNumberId)
                ->first();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a whatsapp integration-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve every active WhatsApp Cloud integration (to check Meta's webhook
     * verify token against)
     *
     * @return Collection
     * @throws Exception
     */
    public function activeWhatsappIntegrations(): Collection
    {
        try {
            return TenantIntegration::where('provider', '=', TenantIntegrationConstant::PROVIDER_WHATSAPP_CLOUD)
                ->where('is_active', '=', TenantIntegrationConstant::ACTIVE)
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching whatsapp integrations-(repository): '
            );

            throw $exception;
        }
    }
}
