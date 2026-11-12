<?php

namespace App\Http\Controllers\V1\Supplier;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supplier\StoreSupplierRequest;
use App\Http\Requests\Supplier\UpdateSupplierRequest;
use App\Services\Supplier\SupplierService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class SupplierController extends Controller implements HasMiddleware
{
    protected SupplierService $supplierService;

    /**
     * @param SupplierService $supplierService
     */
    public function __construct(SupplierService $supplierService)
    {
        $this->supplierService = $supplierService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view supplier', only: ['index', 'show']),
            new Middleware('permission:create supplier', only: ['store']),
            new Middleware('permission:edit supplier', only: ['update']),
            new Middleware('permission:delete supplier', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all suppliers with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'type', 'is_active']);
            $perPage = $request->input('per_page') ?? null;

            $suppliers = $this->supplierService->index($search, $perPage);

            return $this->successResponse(
                data: $suppliers,
                message: 'Suppliers retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching suppliers-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific supplier by ID
     *
     * @param int $supplierId
     * @return JsonResponse
     */
    public function show(int $supplierId): JsonResponse
    {
        try {
            $supplier = $this->supplierService->show($supplierId);

            return $this->successResponse(
                data: $supplier,
                message: 'Supplier retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a supplier-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new supplier
     *
     * @param StoreSupplierRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreSupplierRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for supplier', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $supplier = $this->supplierService->store($request->validated());

            return $this->successResponse(
                data: $supplier,
                message: 'Supplier created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a supplier-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the supplier
     *
     * @param UpdateSupplierRequest $request
     * @param int $supplierId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateSupplierRequest $request, int $supplierId): JsonResponse
    {
        try {
            Log::info('Update request received for supplier: ' . $supplierId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $supplier = $this->supplierService->update($supplierId, $request->validated());

            return $this->successResponse(
                data: $supplier,
                message: 'Supplier updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the supplier-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the supplier
     *
     * @param int $supplierId
     * @return JsonResponse
     */
    public function destroy(int $supplierId): JsonResponse
    {
        try {
            Log::info('Supplier delete request received: ' . $supplierId);

            $this->supplierService->destroy($supplierId);

            return $this->successResponse(
                message: 'Supplier deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the supplier-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
