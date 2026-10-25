<?php

namespace App\Repositories\TenantSetting;

use App\Helpers\ApiExceptionHelper;
use App\Models\TenantSetting;
use Exception;
use Illuminate\Support\Facades\Auth;

class TenantSettingRepository
{
    /**
     *
     * Summary: Retrieve the tenant settings of the current tenant
     *
     * @param int $tenantId
     * @return TenantSetting
     * @throws Exception
     */
    public function show(int $tenantId): TenantSetting
    {
        try {
            return TenantSetting::firstOrCreate(
                ['tenant_id' => $tenantId],
                ['created_by' => Auth::id()]
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a tenant setting-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the tenant settings
     *
     * @param TenantSetting $tenantSetting
     * @param array $tenantSettingData
     * @return TenantSetting
     * @throws Exception
     */
    public function update(TenantSetting $tenantSetting, array $tenantSettingData): TenantSetting
    {
        try {
            $tenantSetting->currency = $tenantSettingData['currency'];
            $tenantSetting->timezone = $tenantSettingData['timezone'];
            $tenantSetting->updated_by = $tenantSettingData['updated_by'];
            $tenantSetting->save();

            return $tenantSetting;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the tenant setting-(repository): '
            );

            throw $exception;
        }
    }
}
