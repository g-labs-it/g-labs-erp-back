<?php

namespace App\Repositories\User;

use App\Constants\UserConstant;
use App\Helpers\ApiExceptionHelper;
use App\Models\User;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class UserRepository
{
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
            $query = User::with([
                'tenant:id,code,name',
            ])->orderBy('id', 'DESC')->where('role', '!=', UserConstant::SUPER_ADMIN);

            if ($search) {
                foreach ($search as $filterKey => $filterValue) {
                    if ($filterValue === null || $filterValue === '') {
                        continue;
                    }

                    switch ($filterKey) {
                        case 'tenant_id':
                            $query->where('tenant_id', '=', $filterValue);
                            break;

                        case 'platform_only':
                            $query->whereNull('tenant_id');
                            break;

                        case 'status':
                            $query->where('status', '=', $filterValue);
                            break;

                        case 'role':
                            $query->where('role', '=', $filterValue);
                            break;

                        case 'search':
                            $query->where(function ($q) use ($filterValue) {
                                $q->where('name', 'like', '%' . $filterValue . '%')
                                    ->orWhere('email', 'like', '%' . $filterValue . '%')
                                    ->orWhere('phone', 'like', '%' . $filterValue . '%');
                            });
                            break;
                    }
                }
            }

            if ($perPage === null) {
                return $query->get();
            }

            return $query->paginate($perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching users-(repository): '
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
            return User::findOrFail($userId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a user-(repository): '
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
     * @throws Exception
     */
    public function store(array $userData): User
    {
        try {
            $user = new User();
            $user->tenant_id = $userData['tenant_id'];
            $user->name = $userData['name'];
            $user->email = $userData['email'];
            $user->phone = $userData['phone'] ?? null;
            $user->address = $userData['address'] ?? null;
            $user->password = $userData['password'];
            $user->profile_picture = $userData['profile_picture'] ?? null;
            $user->status = $userData['status'];
            $user->role = $userData['role'];
            $user->created_by = $userData['created_by'];
            $user->save();

            return $user;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a user-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the user
     *
     * @param User $user
     * @param array $userData
     * @return User
     * @throws Exception
     */
    public function update(User $user, array $userData): User
    {
        try {
            if (isset($userData['name'])) $user->name = $userData['name'];
            if (isset($userData['email'])) $user->email = $userData['email'];
            if (isset($userData['phone'])) $user->phone = $userData['phone'];
            if (array_key_exists('address', $userData)) $user->address = $userData['address'];
            if (isset($userData['profile_picture'])) $user->profile_picture = $userData['profile_picture'];
            if (isset($userData['status'])) $user->status = $userData['status'];
            if (isset($userData['role'])) $user->role = $userData['role'];
            $user->updated_by = $userData['updated_by'];
            $user->save();

            return $user;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the user-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the user
     *
     * @param User $user
     * @return bool
     * @throws Exception
     */
    public function destroy(User $user): bool
    {
        try {
            return (bool)$user->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the user-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Reset the user password
     *
     * @param User $user
     * @param string $hashedPassword
     * @return void
     * @throws Exception
     */
    public function resetPassword(User $user, string $hashedPassword): void
    {
        try {
            $user->password = $hashedPassword;
            $user->save();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while resetting the user password-(repository): '
            );

            throw $exception;
        }
    }
}
