<?php

namespace App\Repositories\Expense;

use App\Helpers\ApiExceptionHelper;
use App\Models\Expense;
use Exception;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ExpenseRepository
{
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
            $query = $this->filtered(Expense::with([
                'expenseCategory:id,name,is_active,deleted_at',
                'createdBy:id,name',
            ]), $search)
                ->orderBy('expense_date', 'DESC')
                ->orderBy('id', 'DESC');

            if ($perPage === null) {
                return $query->get();
            }

            return $query->paginate($perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching expenses-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific expense of a tenant by ID
     *
     * @param int $tenantId
     * @param int $expenseId
     * @return Expense
     * @throws Exception
     */
    public function show(int $tenantId, int $expenseId): Expense
    {
        try {
            return Expense::with([
                'expenseCategory:id,name,is_active,deleted_at',
                'createdBy:id,name',
                'updatedBy:id,name',
            ])
                ->where('tenant_id', '=', $tenantId)
                ->findOrFail($expenseId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an expense-(repository): '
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
            $expense = new Expense();
            $expense->tenant_id = $expenseData['tenant_id'];
            $expense->expense_category_id = $expenseData['expense_category_id'];
            $expense->expense_date = $expenseData['expense_date'];
            $expense->amount = $expenseData['amount'];
            $expense->payment_method = $expenseData['payment_method'];
            $expense->reference = $expenseData['reference'] ?? null;
            $expense->remarks = $expenseData['remarks'] ?? null;
            $expense->created_by = $expenseData['created_by'];
            $expense->save();

            return $expense;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating an expense-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the expense
     *
     * @param Expense $expense
     * @param array $expenseData
     * @return Expense
     * @throws Exception
     */
    public function update(Expense $expense, array $expenseData): Expense
    {
        try {
            $expense->expense_category_id = $expenseData['expense_category_id'];
            $expense->expense_date = $expenseData['expense_date'];
            $expense->amount = $expenseData['amount'];
            $expense->payment_method = $expenseData['payment_method'];
            $expense->reference = $expenseData['reference'] ?? null;
            $expense->remarks = $expenseData['remarks'] ?? null;
            $expense->updated_by = $expenseData['updated_by'];
            $expense->save();

            return $expense;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the expense-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the expense
     *
     * @param Expense $expense
     * @return bool
     * @throws Exception
     */
    public function destroy(Expense $expense): bool
    {
        try {
            return (bool)$expense->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the expense-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Total the expenses matching the filters, overall and per category
     *
     * @param array $search
     * @return array{total: float, count: int, categories: array}
     * @throws Exception
     */
    public function summary(array $search): array
    {
        try {
            $rows = $this->filtered(Expense::query(), $search)
                ->join('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
                ->selectRaw('expenses.expense_category_id, expense_categories.name, SUM(expenses.amount) AS total, '
                    . 'COUNT(*) AS expense_count')
                ->groupBy('expenses.expense_category_id', 'expense_categories.name')
                ->orderByDesc('total')
                ->get();

            return [
                'total' => round((float)$rows->sum('total'), 2),
                'count' => (int)$rows->sum('expense_count'),
                'categories' => $rows->map(fn($row) => [
                    'expense_category_id' => (int)$row->expense_category_id,
                    'name' => $row->name,
                    'total' => round((float)$row->total, 2),
                    'count' => (int)$row->expense_count,
                ])->values()->all(),
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while totalling expenses-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Apply the list filters (tenant, category, payment method, dates, search)
     *
     * @param Builder $query
     * @param array|null $search
     * @return Builder
     */
    private function filtered(Builder $query, array|null $search): Builder
    {
        foreach ($search ?? [] as $filterKey => $filterValue) {
            if ($filterValue === null || $filterValue === '') {
                continue;
            }

            switch ($filterKey) {
                case 'tenant_id':
                    $query->where('expenses.tenant_id', '=', $filterValue);
                    break;

                case 'expense_category_id':
                    $query->where('expenses.expense_category_id', '=', $filterValue);
                    break;

                case 'payment_method':
                    $query->where('expenses.payment_method', '=', $filterValue);
                    break;

                case 'date_from':
                    $query->whereDate('expenses.expense_date', '>=', $filterValue);
                    break;

                case 'date_to':
                    $query->whereDate('expenses.expense_date', '<=', $filterValue);
                    break;

                case 'search':
                    $query->where(function ($subQuery) use ($filterValue) {
                        $subQuery->where('expenses.reference', 'LIKE', '%' . $filterValue . '%')
                            ->orWhere('expenses.remarks', 'LIKE', '%' . $filterValue . '%')
                            ->orWhereHas('expenseCategory', function ($categoryQuery) use ($filterValue) {
                                $categoryQuery->where('name', 'LIKE', '%' . $filterValue . '%');
                            });
                    });
                    break;
            }
        }

        return $query;
    }
}
