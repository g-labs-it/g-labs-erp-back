<?php

namespace App\Http\Controllers\V1\ProductCategory;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductCategory\StoreProductCategoryRequest;
use App\Http\Requests\ProductCategory\UpdateProductCategoryRequest;
use App\Services\ProductCategory\ProductCategoryService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProductCategoryController extends Controller implements HasMiddleware
{
    protected ProductCategoryService $productCategoryService;

    /**
     * @param ProductCategoryService $productCategoryService
     */
    public function __construct(ProductCategoryService $productCategoryService)
    {
        $this->productCategoryService = $productCategoryService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view product category', only: ['index', 'show']),
            new Middleware('permission:create product category', only: ['store']),
            new Middleware('permission:edit product category', only: ['update']),
            new Middleware('permission:delete product category', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all product categories with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'is_active']);
            $perPage = $request->input('per_page') ?? null;

            $productCategories = $this->productCategoryService->index($search, $perPage);

            return $this->successResponse(
                data: $productCategories,
                message: 'Product categories retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching product categories-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific product category by ID
     *
     * @param int $productCategoryId
     * @return JsonResponse
     */
    public function show(int $productCategoryId): JsonResponse
    {
        try {
            $productCategory = $this->productCategoryService->show($productCategoryId);

            return $this->successResponse(
                data: $productCategory,
                message: 'Product category retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a product category-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new product category
     *
     * @param StoreProductCategoryRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreProductCategoryRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for product category', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $productCategory = $this->productCategoryService->store($request->validated());

            return $this->successResponse(
                data: $productCategory,
                message: 'Product category created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a product category-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the product category
     *
     * @param UpdateProductCategoryRequest $request
     * @param int $productCategoryId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateProductCategoryRequest $request, int $productCategoryId): JsonResponse
    {
        try {
            Log::info('Update request received for product category: ' . $productCategoryId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $productCategory = $this->productCategoryService->update($productCategoryId, $request->validated());

            return $this->successResponse(
                data: $productCategory,
                message: 'Product category updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the product category-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the product category
     *
     * @param int $productCategoryId
     * @return JsonResponse
     */
    public function destroy(int $productCategoryId): JsonResponse
    {
        try {
            Log::info('Product category delete request received: ' . $productCategoryId);

            $this->productCategoryService->destroy($productCategoryId);

            return $this->successResponse(
                message: 'Product category deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the product category-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
