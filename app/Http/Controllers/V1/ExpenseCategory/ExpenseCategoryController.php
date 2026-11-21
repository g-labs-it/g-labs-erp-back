<?php

namespace App\Http\Controllers\V1\ExpenseCategory;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ExpenseCategory\StoreExpenseCategoryRequest;
use App\Http\Requests\ExpenseCategory\UpdateExpenseCategoryRequest;
use App\Services\ExpenseCategory\ExpenseCategoryService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExpenseCategoryController extends Controller implements HasMiddleware
{
    protected ExpenseCategoryService $expenseCategoryService;

    /**
     * @param ExpenseCategoryService $expenseCategoryService
     */
    public function __construct(ExpenseCategoryService $expenseCategoryService)
    {
        $this->expenseCategoryService = $expenseCategoryService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view expense category', only: ['index', 'show']),
            new Middleware('permission:create expense category', only: ['store']),
            new Middleware('permission:edit expense category', only: ['update']),
            new Middleware('permission:delete expense category', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all expense categories with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'is_active']);
            $perPage = $request->input('per_page') ?? null;

            $expenseCategorys = $this->expenseCategoryService->index($search, $perPage);

            return $this->successResponse(
                data: $expenseCategorys,
                message: 'Expense categories retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching expense categories-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific expense category by ID
     *
     * @param int $expenseCategoryId
     * @return JsonResponse
     */
    public function show(int $expenseCategoryId): JsonResponse
    {
        try {
            $expenseCategory = $this->expenseCategoryService->show($expenseCategoryId);

            return $this->successResponse(
                data: $expenseCategory,
                message: 'Expense category retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an expense category-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new expense category
     *
     * @param StoreExpenseCategoryRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreExpenseCategoryRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for expense category', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $expenseCategory = $this->expenseCategoryService->store($request->validated());

            return $this->successResponse(
                data: $expenseCategory,
                message: 'Expense category created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating an expense category-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the expense category
     *
     * @param UpdateExpenseCategoryRequest $request
     * @param int $expenseCategoryId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateExpenseCategoryRequest $request, int $expenseCategoryId): JsonResponse
    {
        try {
            Log::info('Update request received for expense category: ' . $expenseCategoryId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $expenseCategory = $this->expenseCategoryService->update($expenseCategoryId, $request->validated());

            return $this->successResponse(
                data: $expenseCategory,
                message: 'Expense category updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the expense category-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the expense category
     *
     * @param int $expenseCategoryId
     * @return JsonResponse
     */
    public function destroy(int $expenseCategoryId): JsonResponse
    {
        try {
            Log::info('Expense category delete request received: ' . $expenseCategoryId);

            $this->expenseCategoryService->destroy($expenseCategoryId);

            return $this->successResponse(
                message: 'Expense category deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the expense category-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
