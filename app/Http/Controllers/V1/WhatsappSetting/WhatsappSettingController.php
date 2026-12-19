<?php

namespace App\Http\Controllers\V1\WhatsappSetting;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\WhatsappSetting\UpdateWhatsappSettingRequest;
use App\Services\WhatsappSetting\WhatsappSettingService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsappSettingController extends Controller implements HasMiddleware
{
    protected WhatsappSettingService $whatsappSettingService;

    /**
     * @param WhatsappSettingService $whatsappSettingService
     */
    public function __construct(WhatsappSettingService $whatsappSettingService)
    {
        $this->whatsappSettingService = $whatsappSettingService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view whatsapp setting', only: ['show']),
            new Middleware('permission:edit whatsapp setting', only: ['update']),
        ];
    }

    /**
     *
     * Summary: Retrieve the WhatsApp settings of the current tenant
     *
     * @return JsonResponse
     */
    public function show(): JsonResponse
    {
        try {
            $whatsappSetting = $this->whatsappSettingService->show();

            return $this->successResponse(
                data: $whatsappSetting,
                message: 'Whatsapp setting retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a whatsapp setting-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.',
            );
        }
    }

    /**
     *
     * Summary: Update the WhatsApp settings
     *
     * @param UpdateWhatsappSettingRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateWhatsappSettingRequest $request): JsonResponse
    {
        try {
            Log::info('Update request received for whatsapp setting', [
                'request_data' => $request->except(array_merge(LogConstant::SENSITIVE_FIELDS, ['instructions'])),
            ]);

            $whatsappSetting = $this->whatsappSettingService->update($request->validated());

            return $this->successResponse(
                data: $whatsappSetting,
                message: 'Whatsapp setting updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the whatsapp setting-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.',
            );
        }
    }
}
