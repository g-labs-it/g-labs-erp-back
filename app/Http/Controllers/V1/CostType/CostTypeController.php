<?php

namespace App\Http\Controllers\V1\CostType;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\CostType\StoreCostTypeRequest;
use App\Http\Requests\CostType\UpdateCostTypeRequest;
use App\Services\CostType\CostTypeService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class CostTypeController extends Controller implements HasMiddleware
{
    protected CostTypeService $costTypeService;

    /**
     * @param CostTypeService $costTypeService
     */
    public function __construct(CostTypeService $costTypeService)
    {
        $this->costTypeService = $costTypeService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view cost type', only: ['index', 'show']),
            new Middleware('permission:create cost type', only: ['store']),
            new Middleware('permission:edit cost type', only: ['update']),
            new Middleware('permission:delete cost type', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all cost types with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'is_active']);
            $perPage = $request->input('per_page') ?? null;

            $costTypes = $this->costTypeService->index($search, $perPage);

            return $this->successResponse(
                data: $costTypes,
                message: 'Cost types retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching cost types-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific cost type by ID
     *
     * @param int $costTypeId
     * @return JsonResponse
     */
    public function show(int $costTypeId): JsonResponse
    {
        try {
            $costType = $this->costTypeService->show($costTypeId);

            return $this->successResponse(
                data: $costType,
                message: 'Cost type retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a cost type-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new cost type
     *
     * @param StoreCostTypeRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreCostTypeRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for cost type', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $costType = $this->costTypeService->store($request->validated());

            return $this->successResponse(
                data: $costType,
                message: 'Cost type created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a cost type-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the cost type
     *
     * @param UpdateCostTypeRequest $request
     * @param int $costTypeId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateCostTypeRequest $request, int $costTypeId): JsonResponse
    {
        try {
            Log::info('Update request received for cost type: ' . $costTypeId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $costType = $this->costTypeService->update($costTypeId, $request->validated());

            return $this->successResponse(
                data: $costType,
                message: 'Cost type updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the cost type-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the cost type
     *
     * @param int $costTypeId
     * @return JsonResponse
     */
    public function destroy(int $costTypeId): JsonResponse
    {
        try {
            Log::info('Cost type delete request received: ' . $costTypeId);

            $this->costTypeService->destroy($costTypeId);

            return $this->successResponse(
                message: 'Cost type deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the cost type-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
