<?php

namespace App\Http\Controllers\V1\User;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\ResetUserPasswordRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Services\User\UserService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class UserController extends Controller implements HasMiddleware
{
    protected UserService $userService;

    /**
     * @param UserService $userService
     */
    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view user', only: ['index', 'show']),
            new Middleware('permission:create user', only: ['store']),
            new Middleware('permission:edit user', only: ['update']),
            new Middleware('permission:delete user', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all users with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'tenant_id', 'platform_only', 'status', 'role']);
            $perPage = $request->input('per_page') ?? null;

            $users = $this->userService->index($search, $perPage);

            return $this->successResponse(
                data: $users,
                message: 'Users retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching users-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific user by ID
     *
     * @param int $userId
     * @return JsonResponse
     */
    public function show(int $userId): JsonResponse
    {
        try {
            $user = $this->userService->show($userId);

            return $this->successResponse(
                data: $user,
                message: 'User retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a user-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new user
     *
     * @param StoreUserRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for user', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $user = $this->userService->store($request->validated());

            return $this->successResponse(
                data: $user,
                message: 'User created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a user-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the user
     *
     * @param UpdateUserRequest $request
     * @param int $userId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateUserRequest $request, int $userId): JsonResponse
    {
        try {
            Log::info('Update request received for user: ' . $userId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $user = $this->userService->update($userId, $request->validated());

            return $this->successResponse(
                data: $user,
                message: 'User updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the user-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the user
     *
     * @param int $userId
     * @return JsonResponse
     */
    public function destroy(int $userId): JsonResponse
    {
        try {
            Log::info('User delete request received: ' . $userId);

            $this->userService->destroy($userId);

            return $this->successResponse(
                message: 'User deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the user-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Reset the user password
     *
     * @param ResetUserPasswordRequest $request
     * @param int $userId
     * @return JsonResponse
     */
    public function resetPassword(ResetUserPasswordRequest $request, int $userId): JsonResponse
    {
        try {
            Log::info('Admin reset password request received for user: ' . $userId,
                ['request_data' => $request->except(LogConstant::SENSITIVE_FIELDS)]
            );

            $this->userService->resetPassword($userId, $request->validated());

            return $this->successResponse(
                message: 'User password reset successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while resetting the user password-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
