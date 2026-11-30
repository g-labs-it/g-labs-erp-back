<?php

namespace App\Services\Expense;

use App\Constants\ExpenseCategoryConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\Expense;
use App\Repositories\Expense\ExpenseRepository;
use App\Repositories\ExpenseCategory\ExpenseCategoryRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ExpenseService
{
    protected ExpenseRepository $expenseRepository;
    protected ExpenseCategoryRepository $expenseCategoryRepository;

    /**
     * @param ExpenseRepository $expenseRepository
     * @param ExpenseCategoryRepository $expenseCategoryRepository
     */
    public function __construct(
        ExpenseRepository         $expenseRepository,
        ExpenseCategoryRepository $expenseCategoryRepository
    )
    {
        $this->expenseRepository = $expenseRepository;
        $this->expenseCategoryRepository = $expenseCategoryRepository;
    }

    /**
     *
     * Summary: Retrieve all expenses with pagination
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

            return $this->expenseRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching expenses-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific expense by ID
     *
     * @param int $expenseId
     * @return Expense
     * @throws Exception
     */
    public function show(int $expenseId): Expense
    {
        try {
            return $this->expenseRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                expenseId: $expenseId
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an expense-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new expense
     *
     * @param array $expenseData
     * @return Expense
     * @throws Exception
     */
    public function store(array $expenseData): Expense
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();

            $this->ensureCategory(
                tenantId: $tenantId,
                expenseCategoryId: (int)$expenseData['expense_category_id'],
                currentCategoryId: null
            );

            $expenseData['tenant_id'] = $tenantId;
            $expenseData['amount'] = round((float)$expenseData['amount'], 2);
            $expenseData['created_by'] = Auth::id() ?? null;

            $expense = $this->expenseRepository->store($expenseData);

            return $this->expenseRepository->show(
                tenantId: $tenantId,
                expenseId: $expense->id
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating an expense-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the expense
     *
     * @param int $expenseId
     * @param array $expenseData
     * @return Expense
     * @throws Exception
     */
    public function update(int $expenseId, array $expenseData): Expense
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();

            $expense = $this->expenseRepository->show(
                tenantId: $tenantId,
                expenseId: $expenseId
            );

            $this->ensureCategory(
                tenantId: $tenantId,
                expenseCategoryId: (int)$expenseData['expense_category_id'],
                currentCategoryId: $expense->expense_category_id
            );

            $expenseData['amount'] = round((float)$expenseData['amount'], 2);
            $expenseData['updated_by'] = Auth::id() ?? null;

            $this->expenseRepository->update($expense, $expenseData);

            return $this->expenseRepository->show(
                tenantId: $tenantId,
                expenseId: $expense->id
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the expense-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the expense
     *
     * @param int $expenseId
     * @return bool
     * @throws Exception
     */
    public function destroy(int $expenseId): bool
    {
        try {
            $expense = $this->expenseRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                expenseId: $expenseId
            );

            return $this->expenseRepository->destroy($expense);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the expense-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Total the expenses matching the list filters
     *
     * @param array|null $search
     * @return array
     * @throws Exception
     */
    public function summary(array|null $search = null): array
    {
        try {
            $search = $search ?? [];
            $search['tenant_id'] = TenantContextHelper::requireTenantId();

            return $this->expenseRepository->summary($search);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while totalling expenses-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The category must be the tenant's and not deleted, and active unless the expense
     * already has it
     *
     * @param int $tenantId
     * @param int $expenseCategoryId
     * @param int|null $currentCategoryId
     * @return void
     * @throws Exception
     */
    private function ensureCategory(int $tenantId, int $expenseCategoryId, int|null $currentCategoryId): void
    {
        $expenseCategory = $this->expenseCategoryRepository->findMany(
            tenantId: $tenantId,
            expenseCategoryIds: [$expenseCategoryId]
        )->first();

        if (!$expenseCategory) {
            throw ValidationException::withMessages([
                'expense_category_id' => 'Select a category.',
            ]);
        }

        if ($expenseCategory->trashed()) {
            throw ValidationException::withMessages([
                'expense_category_id' => $expenseCategory->name . ' has been deleted. Choose another category.',
            ]);
        }

        if ($expenseCategory->is_active !== ExpenseCategoryConstant::ACTIVE
            && $expenseCategory->id !== $currentCategoryId) {
            throw ValidationException::withMessages([
                'expense_category_id' => $expenseCategory->name . ' is inactive. Choose another category.',
            ]);
        }
    }
}
