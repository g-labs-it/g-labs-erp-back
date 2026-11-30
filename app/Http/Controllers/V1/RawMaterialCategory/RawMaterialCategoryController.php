<?php

namespace App\Http\Controllers\V1\RawMaterialCategory;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\RawMaterialCategory\StoreRawMaterialCategoryRequest;
use App\Http\Requests\RawMaterialCategory\UpdateRawMaterialCategoryRequest;
use App\Services\RawMaterialCategory\RawMaterialCategoryService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class RawMaterialCategoryController extends Controller implements HasMiddleware
{
    protected RawMaterialCategoryService $rawMaterialCategoryService;

    /**
     * @param RawMaterialCategoryService $rawMaterialCategoryService
     */
    public function __construct(RawMaterialCategoryService $rawMaterialCategoryService)
    {
        $this->rawMaterialCategoryService = $rawMaterialCategoryService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view raw material category', only: ['index', 'show']),
            new Middleware('permission:create raw material category', only: ['store']),
            new Middleware('permission:edit raw material category', only: ['update']),
            new Middleware('permission:delete raw material category', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all raw material categories with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'is_active']);
            $perPage = $request->input('per_page') ?? null;

            $rawMaterialCategories = $this->rawMaterialCategoryService->index($search, $perPage);

            return $this->successResponse(
                data: $rawMaterialCategories,
                message: 'Raw material categories retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching raw material categories-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific raw material category by ID
     *
     * @param int $rawMaterialCategoryId
     * @return JsonResponse
     */
    public function show(int $rawMaterialCategoryId): JsonResponse
    {
        try {
            $rawMaterialCategory = $this->rawMaterialCategoryService->show($rawMaterialCategoryId);

            return $this->successResponse(
                data: $rawMaterialCategory,
                message: 'Raw material category retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a raw material category-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new raw material category
     *
     * @param StoreRawMaterialCategoryRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreRawMaterialCategoryRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for raw material category', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $rawMaterialCategory = $this->rawMaterialCategoryService->store($request->validated());

            return $this->successResponse(
                data: $rawMaterialCategory,
                message: 'Raw material category created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a raw material category-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the raw material category
     *
     * @param UpdateRawMaterialCategoryRequest $request
     * @param int $rawMaterialCategoryId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateRawMaterialCategoryRequest $request, int $rawMaterialCategoryId): JsonResponse
    {
        try {
            Log::info('Update request received for raw material category: ' . $rawMaterialCategoryId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $rawMaterialCategory = $this->rawMaterialCategoryService->update(
                $rawMaterialCategoryId,
                $request->validated()
            );

            return $this->successResponse(
                data: $rawMaterialCategory,
                message: 'Raw material category updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the raw material category-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the raw material category
     *
     * @param int $rawMaterialCategoryId
     * @return JsonResponse
     */
    public function destroy(int $rawMaterialCategoryId): JsonResponse
    {
        try {
            Log::info('Raw material category delete request received: ' . $rawMaterialCategoryId);

            $this->rawMaterialCategoryService->destroy($rawMaterialCategoryId);

            return $this->successResponse(
                message: 'Raw material category deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the raw material category-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
