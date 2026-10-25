<?php

namespace App\Services\Customer;

use App\Constants\CustomerConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\Customer;
use App\Repositories\Customer\CustomerRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class CustomerService
{
    protected CustomerRepository $customerRepository;

    /**
     * @param CustomerRepository $customerRepository
     */
    public function __construct(CustomerRepository $customerRepository)
    {
        $this->customerRepository = $customerRepository;
    }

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
            $search = $search ?? [];
            $search['tenant_id'] = TenantContextHelper::requireTenantId();

            return $this->customerRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching customers-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific customer by ID
     *
     * @param int $customerId
     * @return Customer
     * @throws Exception
     */
    public function show(int $customerId): Customer
    {
        try {
            $customer = $this->customerRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                customerId: $customerId
            );

            $customer->load(
                'createdBy:id,name',
                'updatedBy:id,name'
            );

            return $customer;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a customer-(service): '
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
            $customerData['tenant_id'] = TenantContextHelper::requireTenantId();
            $customerData['is_active'] = $customerData['is_active'] ?? CustomerConstant::ACTIVE;
            $customerData['created_by'] = Auth::id() ?? null;

            return $this->customerRepository->store($customerData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a customer-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the customer
     *
     * @param int $customerId
     * @param array $customerData
     * @return Customer
     * @throws Exception
     */
    public function update(int $customerId, array $customerData): Customer
    {
        try {
            $customer = $this->customerRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                customerId: $customerId
            );

            $customerData['updated_by'] = Auth::id() ?? null;

            return $this->customerRepository->update($customer, $customerData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the customer-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the customer
     *
     * @param int $customerId
     * @return bool
     * @throws Exception
     */
    public function destroy(int $customerId): bool
    {
        try {
            $customer = $this->customerRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                customerId: $customerId
            );

            return $this->customerRepository->destroy($customer);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the customer-(service): '
            );

            throw $exception;
        }
    }
}
