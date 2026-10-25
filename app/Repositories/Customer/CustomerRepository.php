<?php

namespace App\Repositories\Customer;

use App\Helpers\ApiExceptionHelper;
use App\Helpers\PhoneNumberHelper;
use App\Models\Customer;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CustomerRepository
{
    /**
     *
     * Summary: Retrieve all customers with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = Customer::with([
                'createdBy:id,name',
                'updatedBy:id,name',
            ])->orderBy('id', 'DESC');

            if ($search) {
                foreach ($search as $filterKey => $filterValue) {
                    if ($filterValue === null || $filterValue === '') {
                        continue;
                    }

                    switch ($filterKey) {
                        case 'tenant_id':
                            $query->where('tenant_id', '=', $filterValue);
                            break;

                        case 'is_active':
                            $query->where('is_active', '=', $filterValue);
                            break;

                        case 'search':
                            $phone = PhoneNumberHelper::normalize($filterValue);

                            $query->where(function ($q) use ($filterValue, $phone) {
                                $q->where('code', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhere('name', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhere('email', 'LIKE', '%' . $filterValue . '%');

                                if ($phone !== null) {
                                    $q->orWhere('phone', 'LIKE', '%' . $phone . '%')
                                        ->orWhere('phone_other', 'LIKE', '%' . $phone . '%');
                                }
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
                message: 'An error occurred while fetching customers-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific customer by ID
     *
     * @param int $tenantId
     * @param int $customerId
     * @return Customer
     * @throws Exception
     */
    public function show(int $tenantId, int $customerId): Customer
    {
        try {
            return Customer::with([
                'createdBy:id,name',
                'updatedBy:id,name',
            ])->where('tenant_id', '=', $tenantId)->findOrFail($customerId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a customer-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new customer
     *
     * @param array $customerData
     * @return Customer
     * @throws Exception
     */
    public function store(array $customerData): Customer
    {
        try {
            $customer = new Customer();
            $customer->tenant_id = $customerData['tenant_id'];
            $customer->name = $customerData['name'];
            $customer->phone = $customerData['phone'];
            $customer->phone_other = $customerData['phone_other'] ?? null;
            $customer->email = $customerData['email'] ?? null;
            $customer->address = $customerData['address'] ?? null;
            $customer->city = $customerData['city'] ?? null;
            $customer->remarks = $customerData['remarks'] ?? null;
            $customer->is_active = $customerData['is_active'];
            $customer->created_by = $customerData['created_by'];
            $customer->save();

            return $customer;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a customer-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the customer
     *
     * @param Customer $customer
     * @param array $customerData
     * @return Customer
     * @throws Exception
     */
    public function update(Customer $customer, array $customerData): Customer
    {
        try {
            if (isset($customerData['name'])) $customer->name = $customerData['name'];
            if (isset($customerData['phone'])) $customer->phone = $customerData['phone'];
            if (array_key_exists('phone_other', $customerData)) $customer->phone_other =
                $customerData['phone_other'];
            if (array_key_exists('email', $customerData)) $customer->email = $customerData['email'];
            if (array_key_exists('address', $customerData)) $customer->address = $customerData['address'];
            if (array_key_exists('city', $customerData)) $customer->city = $customerData['city'];
            if (array_key_exists('remarks', $customerData)) $customer->remarks = $customerData['remarks'];
            if (isset($customerData['is_active'])) $customer->is_active = $customerData['is_active'];
            $customer->updated_by = $customerData['updated_by'];
            $customer->save();

            return $customer;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the customer-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the customer
     *
     * @param Customer $customer
     * @return bool
     * @throws Exception
     */
    public function destroy(Customer $customer): bool
    {
        try {
            return (bool)$customer->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the customer-(repository): '
            );

            throw $exception;
        }
    }
}
