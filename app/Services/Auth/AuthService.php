<?php

namespace App\Services\Auth;

use App\Constants\UserConstant;
use App\DTOs\Auth\LoginResultDto;
use App\DTOs\Auth\RegisterResultDto;
use App\Helpers\ApiExceptionHelper;
use App\Jobs\Auth\SendPasswordResetEmailJob;
use App\Models\User;
use App\Repositories\Auth\AuthRepository;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Throwable;

class AuthService
{
    protected AuthRepository $authRepository;

    /**
     * @param AuthRepository $authRepository
     */
    public function __construct(AuthRepository $authRepository)
    {
        $this->authRepository = $authRepository;
    }

    /**
     *
     * Summary: Login a user
     *
     * @param array $loginData
     * @return LoginResultDto
     * @throws Exception
     */
    public function login(array $loginData): LoginResultDto
    {
        try {
            $user = $this->authRepository->attemptLogin($loginData);

            $user->tokens()->delete();

            $user->setAttribute('role', $user->getRoleNames());
            $user->setAttribute('all_permissions', $user->getAllPermissions()->pluck('name'));

            $token = $user->createToken('Personal Access Token')->plainTextToken;

            activity('auth')
                ->causedBy($user)
                ->log('User logged in');

            return new LoginResultDto(
                status: true,
                user: $user,
                token: $token
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while logging in a user-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Register a new user
     *
     * @param array $registerData
     * @return RegisterResultDto
     * @throws Throwable
     */
    public function register(array $registerData): RegisterResultDto
    {
        try {
            if (isset($registerData['profile_picture']) && $registerData['profile_picture'] instanceof UploadedFile) {
                $path = $registerData['profile_picture']->store('users/profile_pictures', 'public');
                $registerData['profile_picture'] = $path;
            }

            $registerData['password'] = Hash::make($registerData['password']);
            $registerData['status'] = UserConstant::STATUS_PENDING;
            $registerData['role'] = UserConstant::USER;
            $registerData['created_by'] = Auth::id() ?? null;

            DB::beginTransaction();

            $user = $this->authRepository->register($registerData);

            if (isset($registerData['role'])) {
                $user->assignRole($registerData['role']);
            }

            $user->setAttribute('role', $user->getRoleNames());
            $user->setAttribute('all_permissions', $user->getAllPermissions()->pluck('name'));

            $token = $user->createToken('Personal Access Token')->plainTextToken;

            DB::commit();

            return new RegisterResultDto(
                user: $user,
                token: $token
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while registering a user-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: User logout
     *
     * @param User $user
     * @return void
     * @throws Exception
     */
    public function logout(User $user): void
    {
        try {
            $this->authRepository->logout($user);

            activity('auth')
                ->causedBy($user)
                ->log('User logged out');

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while logging out a user-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the user profile
     *
     * @param User $user
     * @param array $profileData
     * @return User
     * @throws Exception
     */
    public function updateProfile(User $user, array $profileData): User
    {
        try {
            if (isset($profileData['profile_picture']) && $profileData['profile_picture'] instanceof UploadedFile) {
                $path = $profileData['profile_picture']->store('users/profile_pictures', 'public');
                $profileData['profile_picture'] = $path;
            }

            $profileData['updated_by'] = Auth::id();

            return $this->authRepository->updateProfile($user, $profileData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the user profile-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Change the authenticated user password
     *
     * @param User $user
     * @param array $passwordData
     * @return void
     * @throws Exception
     */
    public function changePassword(User $user, array $passwordData): void
    {
        try {
            if (!Hash::check($passwordData['current_password'], $user->password)) {
                throw new Exception('Current password is incorrect.');
            }

            $hashedPassword = Hash::make($passwordData['password']);

            $this->authRepository->changePassword($user, $hashedPassword);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while changing the user password-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Generate a password reset token and dispatch the reset email job
     *
     * @param string $email
     * @return void
     * @throws Exception
     */
    public function forgotPassword(string $email): void
    {
        try {
            $user = $this->authRepository->findByEmail($email);

            if (!$user) {
                throw new Exception('User not found.', 404);
            }

            $token = Password::createToken($user);

            SendPasswordResetEmailJob::dispatch(
                email: $user->email,
                resetToken: $token,
                userName: $user->name,
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while sending password reset email-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Validate the reset token and update the user's password
     *
     * @param array $resetData
     * @return void
     * @throws Exception
     */
    public function resetPassword(array $resetData): void
    {
        try {
            $user = $this->authRepository->findByEmail($resetData['email']);

            if (!$user) {
                throw new Exception('User not found.', 404);
            }

            $status = Password::reset(
                credentials: [
                    'email' => $resetData['email'],
                    'password' => $resetData['password'],
                    'token' => $resetData['token'],
                ],
                callback: function (User $user, string $password) {
                    $this->authRepository->changePassword($user, Hash::make($password));
                }
            );

            if ($status !== Password::PasswordReset) {
                throw new Exception('Invalid or expired password reset token.', 422);
            }

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while resetting the user password-(service): '
            );

            throw $exception;
        }
    }
}
