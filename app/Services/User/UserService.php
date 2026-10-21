<?php

namespace App\Services\User;

use App\Constants\UserConstant;
use App\Helpers\ApiExceptionHelper;
use App\Models\User;
use App\Repositories\User\UserRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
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
            $actor = Auth::user();

            if ($actor && !$actor->isPlatformStaff()) {
                $search = $search ?? [];
                $search['tenant_id'] = $actor->tenant_id;
                unset($search['platform_only']);
            }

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
            return $this->findForActor($userId);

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

            $userData['tenant_id'] = $this->resolveTenantId($userData);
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

            $user = $this->findForActor($userId);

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
            $user = $this->findForActor($userId);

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
            $user = $this->findForActor($userId);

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

    /**
     *
     * Summary: Resolve the tenant a new user belongs to - tenant staff can only create
     * users in their own tenant, platform staff choose one (or none for platform users)
     *
     * @param array $userData
     * @return int|null
     */
    private function resolveTenantId(array $userData): null|int
    {
        $actor = Auth::user();

        if ($actor && !$actor->isPlatformStaff()) {
            return $actor->tenant_id;
        }

        return $userData['tenant_id'] ?? null;
    }

    /**
     *
     * Summary: Fetch a user and ensure tenant staff can only reach users of their own tenant
     *
     * @param int $userId
     * @return User
     * @throws Exception
     */
    private function findForActor(int $userId): User
    {
        $user = $this->userRepository->show($userId);
        $actor = Auth::user();

        if ($actor && !$actor->isPlatformStaff() && (int)$user->tenant_id !== (int)$actor->tenant_id) {
            throw new ModelNotFoundException('User not found for this tenant.');
        }

        return $user;
    }
}
