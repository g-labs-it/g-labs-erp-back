<?php

namespace App\Http\Controllers\V1\Customer;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Services\Customer\CustomerService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class CustomerController extends Controller implements HasMiddleware
{
    protected CustomerService $customerService;

    /**
     * @param CustomerService $customerService
     */
    public function __construct(CustomerService $customerService)
    {
        $this->customerService = $customerService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view customer', only: ['index', 'show']),
            new Middleware('permission:create customer', only: ['store']),
            new Middleware('permission:edit customer', only: ['update']),
            new Middleware('permission:delete customer', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all customers with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'is_active']);
            $perPage = $request->input('per_page') ?? null;

            $customers = $this->customerService->index($search, $perPage);

            return $this->successResponse(
                data: $customers,
                message: 'Customers retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching customers-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific customer by ID
     *
     * @param int $customerId
     * @return JsonResponse
     */
    public function show(int $customerId): JsonResponse
    {
        try {
            $customer = $this->customerService->show($customerId);

            return $this->successResponse(
                data: $customer,
                message: 'Customer retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a customer-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new customer
     *
     * @param StoreCustomerRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreCustomerRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for customer', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $customer = $this->customerService->store($request->validated());

            return $this->successResponse(
                data: $customer,
                message: 'Customer created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a customer-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the customer
     *
     * @param UpdateCustomerRequest $request
     * @param int $customerId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateCustomerRequest $request, int $customerId): JsonResponse
    {
        try {
            Log::info('Update request received for customer: ' . $customerId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $customer = $this->customerService->update($customerId, $request->validated());

            return $this->successResponse(
                data: $customer,
                message: 'Customer updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the customer-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the customer
     *
     * @param int $customerId
     * @return JsonResponse
     */
    public function destroy(int $customerId): JsonResponse
    {
        try {
            Log::info('Customer delete request received: ' . $customerId);

            $this->customerService->destroy($customerId);

            return $this->successResponse(
                message: 'Customer deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the customer-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
