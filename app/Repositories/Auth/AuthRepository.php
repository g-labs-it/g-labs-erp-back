<?php

namespace App\Repositories\Auth;

use App\Constants\TenantConstant;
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

            if (!$user->isPlatformStaff() && $user->tenant?->status !== TenantConstant::STATUS_ACTIVE) {
                Auth::logout();

                throw new Exception('Your business account is not active. Please contact the administrator.', 403);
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

            if ($user->active_tenant_id !== null) {
                $user->active_tenant_id = null;
                $user->save();
            }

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
     * Summary: Switch the tenant a platform-staff user is currently acting as (or clear it)
     *
     * @param User $user
     * @param int|null $tenantId
     * @return User
     * @throws Exception
     */
    public function switchTenant(User $user, null|int $tenantId): User
    {
        try {
            $user->active_tenant_id = $tenantId;
            $user->save();

            return $user;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while switching the active tenant-(repository): '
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
