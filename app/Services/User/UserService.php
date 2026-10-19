<?php

namespace App\Services\User;

use App\Constants\UserConstant;
use App\Helpers\ApiExceptionHelper;
use App\Models\User;
use App\Repositories\User\UserRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

class UserService
{
    protected UserRepository $userRepository;

    /**
     * @param UserRepository $userRepository
     */
    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /**
     *
     * Summary: Retrieve all users with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            return $this->userRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching users-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific user by ID
     *
     * @param int $userId
     * @return User|null
     * @throws Exception
     */
    public function show(int $userId): User|null
    {
        try {
            return $this->userRepository->show($userId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a user-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new user
     *
     * @param array $userData
     * @return User
     * @throws Throwable
     */
    public function store(array $userData): User
    {
        try {
            if (isset($userData['profile_picture']) && $userData['profile_picture'] instanceof UploadedFile) {
                $path = $userData['profile_picture']->store('users/profile_pictures', 'public');
                $userData['profile_picture'] = $path;
            }

            $userData['status'] = $userData['status'] ?? UserConstant::STATUS_PENDING;
            $userData['created_by'] = Auth::id() ?? null;

            DB::beginTransaction();

            $user = $this->userRepository->store($userData);

            if (isset($userData['role'])) {
                $user->syncRoles([$userData['role']]);
            }

            DB::commit();

            return $user;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating a user-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the user
     *
     * @param int $userId
     * @param array $userData
     * @return User
     * @throws Throwable
     */
    public function update(int $userId, array $userData): User
    {
        try {
            if (isset($userData['profile_picture']) && $userData['profile_picture'] instanceof UploadedFile) {
                $path = $userData['profile_picture']->store('users/profile_pictures', 'public');
                $userData['profile_picture'] = $path;
            }

            $userData['status'] = $userData['status'] ?? UserConstant::STATUS_PENDING;
            $userData['updated_by'] = Auth::id() ?? null;

            DB::beginTransaction();

            $user = $this->userRepository->show($userId);

            $user = $this->userRepository->update($user, $userData);

            if (isset($userData['role'])) {
                $user->syncRoles([$userData['role']]);
            }

            DB::commit();

            return $user;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while updating the user-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the user
     *
     * @param int $userId
     * @return bool
     * @throws Exception
     */
    public function destroy(int $userId): bool
    {
        try {
            $user = $this->userRepository->show($userId);

            return $this->userRepository->destroy($user);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the user-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Reset the user password
     *
     * @param array $passwordData
     * @param int $userId
     * @return void
     * @throws Exception
     */
    public function resetPassword(int $userId, array $passwordData): void
    {
        try {
            $user = $this->userRepository->show($userId);

            $hashedPassword = Hash::make($passwordData['password']);

            $this->userRepository->resetPassword($user, $hashedPassword);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while resetting the user password-(service): '
            );

            throw $exception;
        }
    }
}
