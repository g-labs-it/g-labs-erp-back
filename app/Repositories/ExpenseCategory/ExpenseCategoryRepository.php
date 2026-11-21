<?php

namespace App\Repositories\ExpenseCategory;

use App\Helpers\ApiExceptionHelper;
use App\Models\ExpenseCategory;
use App\Models\Expense;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ExpenseCategoryRepository
{
    /**
     *
     * Summary: Retrieve all expense categories with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = ExpenseCategory::orderBy('name');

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
                            $query->where('name', 'LIKE', '%' . $filterValue . '%');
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
                message: 'An error occurred while fetching expense categories-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific expense category by ID
     *
     * @param int $tenantId
     * @param int $expenseCategoryId
     * @return ExpenseCategory
     * @throws Exception
     */
    public function show(int $tenantId, int $expenseCategoryId): ExpenseCategory
    {
        try {
            return ExpenseCategory::where('tenant_id', '=', $tenantId)->findOrFail($expenseCategoryId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an expense category-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new expense category
     *
     * @param array $expenseCategoryData
     * @return ExpenseCategory
     * @throws Exception
     */
    public function store(array $expenseCategoryData): ExpenseCategory
    {
        try {
            $expenseCategory = new ExpenseCategory();
            $expenseCategory->tenant_id = $expenseCategoryData['tenant_id'];
            $expenseCategory->name = $expenseCategoryData['name'];
            $expenseCategory->is_active = $expenseCategoryData['is_active'];
            $expenseCategory->created_by = $expenseCategoryData['created_by'];
            $expenseCategory->save();

            return $expenseCategory;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating an expense category-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the expense category
     *
     * @param ExpenseCategory $expenseCategory
     * @param array $expenseCategoryData
     * @return ExpenseCategory
     * @throws Exception
     */
    public function update(ExpenseCategory $expenseCategory, array $expenseCategoryData): ExpenseCategory
    {
        try {
            $expenseCategory->name = $expenseCategoryData['name'];
            $expenseCategory->is_active = $expenseCategoryData['is_active'];
            $expenseCategory->updated_by = $expenseCategoryData['updated_by'];
            $expenseCategory->save();

            return $expenseCategory;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the expense category-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the expense category
     *
     * @param ExpenseCategory $expenseCategory
     * @return bool
     * @throws Exception
     */
    public function destroy(ExpenseCategory $expenseCategory): bool
    {
        try {
            return (bool)$expenseCategory->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the expense category-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve several expense categories of a tenant by ID, deleted ones included
     *
     * @param int $tenantId
     * @param array $expenseCategoryIds
     * @return Collection
     * @throws Exception
     */
    public function findMany(int $tenantId, array $expenseCategoryIds): Collection
    {
        try {
            return ExpenseCategory::withTrashed()
                ->where('tenant_id', '=', $tenantId)
                ->whereIn('id', $expenseCategoryIds)
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching expense categories-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Count the non deleted expenses filed under an expense category
     *
     * @param int $expenseCategoryId
     * @return int
     * @throws Exception
     */
    public function countExpensesUsing(int $expenseCategoryId): int
    {
        try {
            return Expense::where('expense_category_id', '=', $expenseCategoryId)->count();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting expenses using an expense category-(repository): '
            );

            throw $exception;
        }
    }
}
