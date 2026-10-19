<?php

namespace App\Repositories\Auth;

use App\Constants\UserConstant;
use App\Helpers\ApiExceptionHelper;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Auth;

class AuthRepository
{
    /**
     *
     * Summary: Attempt to authenticate a user
     *
     * @param array $credentials
     * @return User
     * @throws Exception
     */
    public function attemptLogin(array $credentials): User
    {
        try {
            if (!Auth::attempt($credentials)) {
                throw new Exception('Invalid credentials.', 401);
            }

            /** @var User $user */
            $user = Auth::user();

            if ($user->status !== UserConstant::STATUS_APPROVED) {
                Auth::logout();

                throw new Exception('Your account is not approved. Please contact the administrator.', 403);
            }

            return $user;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while attempting login-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Register a new user
     *
     * @param array $registerData
     * @return User
     * @throws Exception
     */
    public function register(array $registerData): User
    {
        try {
            $user = new User();
            $user->name = $registerData['name'];
            $user->email = $registerData['email'];
            $user->phone = $registerData['phone'] ?? null;
            $user->password = $registerData['password'];
            $user->address = $profileData['address'] ?? null;
            if (isset($profileData['profile_picture'])) {
                $user->profile_picture = $profileData['profile_picture'];
            }
            $user->status = $registerData['status'];
            $user->role = $registerData['role'];
            $user->created_by = $registerData['created_by'];
            $user->save();

            return $user;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while registering a user-(repository): '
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
            $user->currentAccessToken()?->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while logout an user-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the authenticated user profile
     *
     * @param User $user
     * @param array $profileData
     * @return User
     * @throws Exception
     */
    public function updateProfile(User $user, array $profileData): User
    {
        try {
            $user->name = $profileData['name'];
            $user->phone = $profileData['phone'] ?? null;
            $user->address = $profileData['address'] ?? null;
            if (isset($profileData['profile_picture'])) {
                $user->profile_picture = $profileData['profile_picture'];
            }
            $user->updated_by = $profileData['updated_by'];
            $user->save();

            return $user;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the user profile-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Change the authenticated user password
     *
     * @param User $user
     * @param string $hashedPassword
     * @return void
     * @throws Exception
     */
    public function changePassword(User $user, string $hashedPassword): void
    {
        try {
            $user->password = $hashedPassword;
            $user->save();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while changing the user password-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Find a user by email
     *
     * @param string $email
     * @return User|null
     */
    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }
}
