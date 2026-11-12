<?php

namespace App\Http\Controllers\V1\Product;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Services\Product\ProductService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProductController extends Controller implements HasMiddleware
{
    protected ProductService $productService;

    /**
     * @param ProductService $productService
     */
    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view product', only: ['index', 'show']),
            new Middleware('permission:create product', only: ['store']),
            new Middleware('permission:edit product', only: ['update']),
            new Middleware('permission:delete product', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all products with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only([
                'search',
                'is_purchasable',
                'is_manufacturable',
                'product_category_id',
                'is_active',
            ]);
            $perPage = $request->input('per_page') ?? null;

            $products = $this->productService->index($search, $perPage);

            return $this->successResponse(
                data: $products,
                message: 'Products retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching products-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific product by ID
     *
     * @param int $productId
     * @return JsonResponse
     */
    public function show(int $productId): JsonResponse
    {
        try {
            $product = $this->productService->show($productId);

            return $this->successResponse(
                data: $product,
                message: 'Product retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a product-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new product
     *
     * @param StoreProductRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for product', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $product = $this->productService->store($request->validated());

            return $this->successResponse(
                data: $product,
                message: 'Product created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a product-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the product
     *
     * @param UpdateProductRequest $request
     * @param int $productId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateProductRequest $request, int $productId): JsonResponse
    {
        try {
            Log::info('Update request received for product: ' . $productId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $product = $this->productService->update($productId, $request->validated());

            return $this->successResponse(
                data: $product,
                message: 'Product updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the product-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the product
     *
     * @param int $productId
     * @return JsonResponse
     */
    public function destroy(int $productId): JsonResponse
    {
        try {
            Log::info('Product delete request received: ' . $productId);

            $this->productService->destroy($productId);

            return $this->successResponse(
                message: 'Product deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the product-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
