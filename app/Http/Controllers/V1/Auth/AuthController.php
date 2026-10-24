<?php

namespace App\Http\Controllers\V1\Auth;

use App\Constants\LogConstant;
use App\Constants\MessageConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\SwitchTenantRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Services\Auth\AuthService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    protected AuthService $authService;

    /**
     * @param AuthService $authService
     */
    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     *
     * Summary: Login a user
     *
     * @param LoginRequest $request
     * @return JsonResponse
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            Log::info('User login request received', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $loginResult = $this->authService->login($request->validated());

            return $this->successResponse(
                data: $loginResult,
                message: 'User login successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while logging in a user-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.',
                statusCode: $exception->getCode() >= 400 && $exception->getCode() < 600 ? $exception->getCode() : 500
            );
        }
    }

    /**
     *
     * Summary: User logout
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            Log::info('User logout request received', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $this->authService->logout($request->user());

            return $this->successResponse(
                message: 'User logout successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while logging out a user-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the user profile
     *
     * @param UpdateProfileRequest $request
     * @return JsonResponse
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        try {
            Log::info('Update profile request received for user: ' . $request->user()->id, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $user = $this->authService->updateProfile($request->user(), $request->validated());

            $user->setAttribute('role', $user->getRoleNames());
            $user->setAttribute('all_permissions', $user->getAllPermissions()->pluck('name'));

            return $this->successResponse(
                data: $user,
                message: 'Profile updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the user profile-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Switch the tenant a platform-staff user is currently acting as (or clear it)
     *
     * @param SwitchTenantRequest $request
     * @return JsonResponse
     */
    public function switchTenant(SwitchTenantRequest $request): JsonResponse
    {
        try {
            Log::info('Switch tenant request received for user: ' . $request->user()->id, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $user = $this->authService->switchTenant($request->user(), $request->validated());

            return $this->successResponse(
                data: $user,
                message: 'Active tenant switched successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while switching the active tenant-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: $exception->getMessage() === 'Only platform staff can switch tenant context.'
                    ? $exception->getMessage()
                    : 'Something went wrong.',
                statusCode: $exception->getCode() >= 400 && $exception->getCode() < 600 ? $exception->getCode() : 500
            );
        }
    }

    /**
     *
     * Summary: Change the authenticated user password
     *
     * @param ChangePasswordRequest $request
     * @return JsonResponse
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        try {
            Log::info('Change Password request received for user: ' . $request->user()->id, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $this->authService->changePassword($request->user(), $request->validated());

            return $this->successResponse(
                message: 'Password changed successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while changing the user password-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: $exception->getMessage() === 'Current password is incorrect.'
                    ? 'Current password is incorrect.'
                    : 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Send password reset token to the user's email
     *
     * @param ForgotPasswordRequest $request
     * @return JsonResponse
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        try {
            Log::info('Forgot password request received', [
                'email' => $request->email,
            ]);

            $this->authService->forgotPassword($request->email);

            return $this->successResponse(
                message: MessageConstant::PASSWORD_RESET_LINK_SENT_MESSAGE
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while sending password reset email-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Reset the user's password using the provided token
     *
     * @param ResetPasswordRequest $request
     * @return JsonResponse
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        try {
            Log::info('Reset password request received', [
                'email' => $request->email,
            ]);

            $this->authService->resetPassword($request->validated());

            return $this->successResponse(
                message: 'Password has been reset successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while resetting the user password-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: $exception->getMessage() === 'Invalid or expired password reset token.'
                    ? 'Invalid or expired password reset token.'
                    : 'Something went wrong.',
                statusCode: $exception->getCode() >= 400 && $exception->getCode() < 600
                    ? $exception->getCode()
                    : 500
            );
        }
    }
}
