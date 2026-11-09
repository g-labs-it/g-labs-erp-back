<?php

namespace App\Http\Controllers\V1\City;

use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Services\City\CityService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CityController extends Controller
{
    protected CityService $cityService;

    /**
     * @param CityService $cityService
     */
    public function __construct(CityService $cityService)
    {
        $this->cityService = $cityService;
    }

    /**
     *
     * Summary: Search cities by name
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->input('search');

            $cities = $this->cityService->index(
                search: is_string($search) ? $search : null
            );

            return $this->successResponse(
                data: $cities,
                message: 'Cities retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching cities-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
