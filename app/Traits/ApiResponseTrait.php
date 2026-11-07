<?php

namespace App\Traits;

use App\Constants\MessageConstant;
use Exception;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

trait ApiResponseTrait
{
    /**
     *
     * Summary: Return a success JSON response
     *
     * @param array|Collection|Arrayable|null $data
     * @param string|null $message
     * @param int $statusCode
     * @return JsonResponse
     */
    protected function successResponse(
        array|Collection|Arrayable|null $data = null,
        string|null                     $message = null,
        int                             $statusCode = 200
    ): JsonResponse
    {
        $response = [
            'status' => 'success',
            'timestamp' => now()->toDateTimeString(),
        ];

        if ($message !== null) {
            $response['message'] = $message;
        }

        if (!empty($data)) {
            $response['data'] = $data;
        }

        return response()->json($response, $statusCode, [
            'Access-Control-Allow-Origin' => '*',
            'Content-Type' => 'application/json',
        ]);
    }

    /**
     *
     * Summary: Return an error JSON response
     *
     * @param array|Collection|Arrayable $data
     * @param Exception|null $exception
     * @param string $message
     * @param int $statusCode
     * @return JsonResponse
     */
    protected function errorResponse(
        array|Collection|Arrayable $data = [],
        Exception|null             $exception = null,
        string                     $message = MessageConstant::GENERAL_RESPONSE_ERROR_MESSAGE,
        int                        $statusCode = 500
    ): JsonResponse
    {
        if ($exception instanceof ModelNotFoundException) {
            $statusCode = 404;
            $message = MessageConstant::NOT_FOUND_RESPONSE_MESSAGE;
        }

        if ($exception instanceof ValidationException) {
            return response()->json([
                'status' => 'failed',
                'message' => 'Validation errors',
                'errors' => $exception->errors(),
                'timestamp' => now()->toDateTimeString(),
            ], 422, [
                'Access-Control-Allow-Origin' => '*',
                'Content-Type' => 'application/json',
            ]);
        }

        $response = [
            'status' => 'error',
            'message' => $message,
            'timestamp' => now()->toDateTimeString(),
        ];

        if ($exception !== null && ($statusCode < 500 || config('app.debug'))) {
            $response['errors'] = $exception->getMessage();
        }

        if (!empty($data)) {
            $response['data'] = $data;
        }

        return response()->json($response, $statusCode, [
            'Access-Control-Allow-Origin' => '*',
            'Content-Type' => 'application/json',
        ]);
    }
}
