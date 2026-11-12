<?php

namespace App\Http\Controllers\V1\ProductVariant;

use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Services\ProductVariant\ProductVariantService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ProductVariantController extends Controller implements HasMiddleware
{
    protected ProductVariantService $productVariantService;

    /**
     * @param ProductVariantService $productVariantService
     */
    public function __construct(ProductVariantService $productVariantService)
    {
        $this->productVariantService = $productVariantService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view product', only: ['index', 'show']),
        ];
    }

    /**
     *
     * Summary: Retrieve all product variants with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'product_id', 'is_purchasable', 'is_manufacturable', 'is_active']);
            $perPage = $request->input('per_page') ?? null;

            $productVariants = $this->productVariantService->index($search, $perPage);

            return $this->successResponse(
                data: $productVariants,
                message: 'Product variants retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching product variants-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific product variant by ID
     *
     * @param int $productVariantId
     * @return JsonResponse
     */
    public function show(int $productVariantId): JsonResponse
    {
        try {
            $productVariant = $this->productVariantService->show($productVariantId);

            return $this->successResponse(
                data: $productVariant,
                message: 'Product variant retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a product variant-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
