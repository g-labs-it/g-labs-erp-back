<?php

namespace App\Repositories\WhatsappSetting;

use App\Constants\WhatsappSettingConstant;
use App\Helpers\ApiExceptionHelper;
use App\Models\WhatsappSetting;
use Exception;
use Illuminate\Support\Facades\Auth;

class WhatsappSettingRepository
{
    /**
     *
     * Summary: Retrieve the WhatsApp settings of the current tenant
     *
     * @param int $tenantId
     * @return WhatsappSetting
     * @throws Exception
     */
    public function show(int $tenantId): WhatsappSetting
    {
        try {
            return WhatsappSetting::firstOrCreate(
                ['tenant_id' => $tenantId],
                [
                    'bot_mode' => WhatsappSettingConstant::BOT_MODE_OFF,
                    'instructions' => WhatsappSettingConstant::DEFAULT_INSTRUCTIONS,
                    'created_by' => Auth::id(),
                ]
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a whatsapp setting-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the WhatsApp settings
     *
     * @param WhatsappSetting $whatsappSetting
     * @param array $whatsappSettingData
     * @return WhatsappSetting
     * @throws Exception
     */
    public function update(WhatsappSetting $whatsappSetting, array $whatsappSettingData): WhatsappSetting
    {
        try {
            if (isset($whatsappSettingData['bot_mode'])) $whatsappSetting->bot_mode = $whatsappSettingData['bot_mode'];
            if (array_key_exists('instructions', $whatsappSettingData)) $whatsappSetting->instructions =
                $whatsappSettingData['instructions'];
            $whatsappSetting->updated_by = $whatsappSettingData['updated_by'];
            $whatsappSetting->save();

            return $whatsappSetting;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the whatsapp setting-(repository): '
            );

            throw $exception;
        }
    }
}
