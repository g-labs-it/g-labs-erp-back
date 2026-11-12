<?php

namespace App\Http\Controllers\V1\RawMaterialMovement;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\RawMaterialMovement\StoreRawMaterialMovementRequest;
use App\Services\RawMaterialMovement\RawMaterialMovementService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class RawMaterialMovementController extends Controller implements HasMiddleware
{
    protected RawMaterialMovementService $rawMaterialMovementService;

    /**
     * @param RawMaterialMovementService $rawMaterialMovementService
     */
    public function __construct(RawMaterialMovementService $rawMaterialMovementService)
    {
        $this->rawMaterialMovementService = $rawMaterialMovementService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view raw material', only: ['index']),
            new Middleware('permission:create raw material movement', only: ['store']),
        ];
    }

    /**
     *
     * Summary: Retrieve all raw material movements with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['raw_material_id', 'type']);
            $perPage = $request->input('per_page') ?? null;

            $rawMaterialMovements = $this->rawMaterialMovementService->index($search, $perPage);

            return $this->successResponse(
                data: $rawMaterialMovements,
                message: 'Raw material movements retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching raw material movements-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new raw material movement
     *
     * @param StoreRawMaterialMovementRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreRawMaterialMovementRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for raw material movement', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $rawMaterialMovement = $this->rawMaterialMovementService->store($request->validated());

            return $this->successResponse(
                data: $rawMaterialMovement,
                message: 'Raw material movement updated successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a raw material movement-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
