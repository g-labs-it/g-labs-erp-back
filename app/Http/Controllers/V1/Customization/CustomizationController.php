<?php

namespace App\Http\Controllers\V1\Customization;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customization\StoreCustomizationRequest;
use App\Http\Requests\Customization\UpdateCustomizationRequest;
use App\Services\Customization\CustomizationService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class CustomizationController extends Controller implements HasMiddleware
{
    protected CustomizationService $customizationService;

    /**
     * @param CustomizationService $customizationService
     */
    public function __construct(CustomizationService $customizationService)
    {
        $this->customizationService = $customizationService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view customization', only: ['index', 'show']),
            new Middleware('permission:create customization', only: ['store']),
            new Middleware('permission:edit customization', only: ['update']),
            new Middleware('permission:delete customization', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all customizations with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'is_active', 'charge_type']);
            $perPage = $request->input('per_page') ?? null;

            $customizations = $this->customizationService->index($search, $perPage);

            return $this->successResponse(
                data: $customizations,
                message: 'Customizations retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching customizations-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific customization by ID
     *
     * @param int $customizationId
     * @return JsonResponse
     */
    public function show(int $customizationId): JsonResponse
    {
        try {
            $customization = $this->customizationService->show($customizationId);

            return $this->successResponse(
                data: $customization,
                message: 'Customization retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a customization-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new customization
     *
     * @param StoreCustomizationRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreCustomizationRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for customization', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $customization = $this->customizationService->store($request->validated());

            return $this->successResponse(
                data: $customization,
                message: 'Customization created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a customization-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the customization
     *
     * @param UpdateCustomizationRequest $request
     * @param int $customizationId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateCustomizationRequest $request, int $customizationId): JsonResponse
    {
        try {
            Log::info('Update request received for customization: ' . $customizationId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $customization = $this->customizationService->update($customizationId, $request->validated());

            return $this->successResponse(
                data: $customization,
                message: 'Customization updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the customization-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the customization
     *
     * @param int $customizationId
     * @return JsonResponse
     */
    public function destroy(int $customizationId): JsonResponse
    {
        try {
            Log::info('Customization delete request received: ' . $customizationId);

            $this->customizationService->destroy($customizationId);

            return $this->successResponse(
                message: 'Customization deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the customization-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
