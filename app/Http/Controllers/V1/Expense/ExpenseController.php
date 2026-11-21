<?php

namespace App\Http\Controllers\V1\Expense;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Expense\StoreExpenseRequest;
use App\Http\Requests\Expense\UpdateExpenseRequest;
use App\Services\Expense\ExpenseService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExpenseController extends Controller implements HasMiddleware
{
    protected ExpenseService $expenseService;

    /**
     * @param ExpenseService $expenseService
     */
    public function __construct(ExpenseService $expenseService)
    {
        $this->expenseService = $expenseService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view expense', only: ['index', 'show', 'summary']),
            new Middleware('permission:create expense', only: ['store']),
            new Middleware('permission:edit expense', only: ['update']),
            new Middleware('permission:delete expense', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all expenses with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'expense_category_id', 'payment_method', 'date_from', 'date_to']);
            $perPage = $request->input('per_page') ?? null;

            $expenses = $this->expenseService->index($search, $perPage);

            return $this->successResponse(
                data: $expenses,
                message: 'Expenses retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching expenses-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific expense by ID
     *
     * @param int $expenseId
     * @return JsonResponse
     */
    public function show(int $expenseId): JsonResponse
    {
        try {
            $expense = $this->expenseService->show($expenseId);

            return $this->successResponse(
                data: $expense,
                message: 'Expense retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a expense-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new expense
     *
     * @param StoreExpenseRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreExpenseRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for expense', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $expense = $this->expenseService->store($request->validated());

            return $this->successResponse(
                data: $expense,
                message: 'Expense created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a expense-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the expense
     *
     * @param UpdateExpenseRequest $request
     * @param int $expenseId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateExpenseRequest $request, int $expenseId): JsonResponse
    {
        try {
            Log::info('Update request received for expense: ' . $expenseId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $expense = $this->expenseService->update($expenseId, $request->validated());

            return $this->successResponse(
                data: $expense,
                message: 'Expense updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the expense-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the expense
     *
     * @param int $expenseId
     * @return JsonResponse
     */
    public function destroy(int $expenseId): JsonResponse
    {
        try {
            Log::info('Expense delete request received: ' . $expenseId);

            $this->expenseService->destroy($expenseId);

            return $this->successResponse(
                message: 'Expense deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the expense-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Total the expenses matching the list filters, overall and per category
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function summary(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'expense_category_id', 'payment_method', 'date_from', 'date_to']);

            $summary = $this->expenseService->summary($search);

            return $this->successResponse(
                data: $summary,
                message: 'Expense summary retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while totalling expenses-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
