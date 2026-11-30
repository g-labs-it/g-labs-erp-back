<?php

namespace App\Http\Controllers\V1\RawMaterial;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\RawMaterial\StoreRawMaterialRequest;
use App\Http\Requests\RawMaterial\UpdateRawMaterialRequest;
use App\Services\RawMaterial\RawMaterialService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class RawMaterialController extends Controller implements HasMiddleware
{
    protected RawMaterialService $rawMaterialService;

    /**
     * @param RawMaterialService $rawMaterialService
     */
    public function __construct(RawMaterialService $rawMaterialService)
    {
        $this->rawMaterialService = $rawMaterialService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view raw material', only: ['index', 'show']),
            new Middleware('permission:create raw material', only: ['store']),
            new Middleware('permission:edit raw material', only: ['update']),
            new Middleware('permission:delete raw material', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all raw materials with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'raw_material_category_id', 'low_stock', 'is_active']);
            $perPage = $request->input('per_page') ?? null;

            $rawMaterials = $this->rawMaterialService->index($search, $perPage);

            return $this->successResponse(
                data: $rawMaterials,
                message: 'Raw materials retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching raw materials-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific raw material by ID
     *
     * @param int $rawMaterialId
     * @return JsonResponse
     */
    public function show(int $rawMaterialId): JsonResponse
    {
        try {
            $rawMaterial = $this->rawMaterialService->show($rawMaterialId);

            return $this->successResponse(
                data: $rawMaterial,
                message: 'Raw material retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a raw material-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new raw material
     *
     * @param StoreRawMaterialRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreRawMaterialRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for raw material', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $rawMaterial = $this->rawMaterialService->store($request->validated());

            return $this->successResponse(
                data: $rawMaterial,
                message: 'Raw material created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a raw material-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the raw material
     *
     * @param UpdateRawMaterialRequest $request
     * @param int $rawMaterialId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateRawMaterialRequest $request, int $rawMaterialId): JsonResponse
    {
        try {
            Log::info('Update request received for raw material: ' . $rawMaterialId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $rawMaterial = $this->rawMaterialService->update($rawMaterialId, $request->validated());

            return $this->successResponse(
                data: $rawMaterial,
                message: 'Raw material updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the raw material-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the raw material
     *
     * @param int $rawMaterialId
     * @return JsonResponse
     * @throws Throwable
     */
    public function destroy(int $rawMaterialId): JsonResponse
    {
        try {
            Log::info('Raw material delete request received: ' . $rawMaterialId);

            $this->rawMaterialService->destroy($rawMaterialId);

            return $this->successResponse(
                message: 'Raw material deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the raw material-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
