<?php

namespace App\Services\WhatsappSetting;

use App\Constants\TenantIntegrationConstant;
use App\Constants\WhatsappSettingConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\WhatsappSetting;
use App\Repositories\TenantIntegration\TenantIntegrationRepository;
use App\Repositories\WhatsappSetting\WhatsappSettingRepository;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class WhatsappSettingService
{
    protected WhatsappSettingRepository $whatsappSettingRepository;
    protected TenantIntegrationRepository $tenantIntegrationRepository;

    /**
     * @param WhatsappSettingRepository $whatsappSettingRepository
     * @param TenantIntegrationRepository $tenantIntegrationRepository
     */
    public function __construct(
        WhatsappSettingRepository   $whatsappSettingRepository,
        TenantIntegrationRepository $tenantIntegrationRepository
    )
    {
        $this->whatsappSettingRepository = $whatsappSettingRepository;
        $this->tenantIntegrationRepository = $tenantIntegrationRepository;
    }

    /**
     *
     * Summary: Retrieve the WhatsApp settings of the current tenant
     *
     * @return WhatsappSetting
     * @throws Exception
     */
    public function show(): WhatsappSetting
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();
            $whatsappSetting = $this->whatsappSettingRepository->show($tenantId);

            $whatsappSetting->load('updatedBy:id,name');

            return $this->withConnections($tenantId, $whatsappSetting);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a whatsapp setting-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the WhatsApp settings
     *
     * @param array $whatsappSettingData
     * @return WhatsappSetting
     * @throws Exception
     */
    public function update(array $whatsappSettingData): WhatsappSetting
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();
            $whatsappSetting = $this->whatsappSettingRepository->show($tenantId);

            if (isset($whatsappSettingData['bot_mode'])
                && (int)$whatsappSettingData['bot_mode'] !== WhatsappSettingConstant::BOT_MODE_OFF) {
                $connections = $this->connections($tenantId);

                if (!$connections['whatsapp_connected'] || !$connections['ai_connected']) {
                    throw ValidationException::withMessages([
                        'bot_mode' => 'Connect WhatsApp Cloud and Claude AI in Settings > Integrations first.',
                    ]);
                }
            }

            $whatsappSettingData['updated_by'] = Auth::id() ?? null;

            $whatsappSetting = $this->whatsappSettingRepository->update($whatsappSetting, $whatsappSettingData);

            return $this->withConnections($tenantId, $whatsappSetting);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the whatsapp setting-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Add the connection state, webhook URL and starter rulebook to the settings
     *
     * @param int $tenantId
     * @param WhatsappSetting $whatsappSetting
     * @return WhatsappSetting
     * @throws Exception
     */
    private function withConnections(int $tenantId, WhatsappSetting $whatsappSetting): WhatsappSetting
    {
        foreach ($this->connections($tenantId) as $key => $value) {
            $whatsappSetting->setAttribute($key, $value);
        }

        $whatsappSetting->setAttribute('webhook_url', url('/api/v1/whatsapp/webhook'));
        $whatsappSetting->setAttribute('default_instructions', WhatsappSettingConstant::DEFAULT_INSTRUCTIONS);

        return $whatsappSetting;
    }

    /**
     *
     * Summary: Whether the tenant has active WhatsApp Cloud and Claude AI integrations
     *
     * @param int $tenantId
     * @return array{whatsapp_connected: bool, ai_connected: bool}
     * @throws Exception
     */
    private function connections(int $tenantId): array
    {
        return [
            'whatsapp_connected' => $this->tenantIntegrationRepository->findActiveByProvider(
                    $tenantId,
                    TenantIntegrationConstant::PROVIDER_WHATSAPP_CLOUD
                ) !== null,
            'ai_connected' => $this->tenantIntegrationRepository->findActiveByProvider(
                    $tenantId,
                    TenantIntegrationConstant::PROVIDER_ANTHROPIC
                ) !== null,
        ];
    }
}
