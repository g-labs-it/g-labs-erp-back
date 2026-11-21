<?php

namespace App\Services\ExpenseCategory;

use App\Constants\ExpenseCategoryConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\ExpenseCategory;
use App\Repositories\ExpenseCategory\ExpenseCategoryRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ExpenseCategoryService
{
    protected ExpenseCategoryRepository $expenseCategoryRepository;

    /**
     * @param ExpenseCategoryRepository $expenseCategoryRepository
     */
    public function __construct(ExpenseCategoryRepository $expenseCategoryRepository)
    {
        $this->expenseCategoryRepository = $expenseCategoryRepository;
    }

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
            $search = $search ?? [];
            $search['tenant_id'] = TenantContextHelper::requireTenantId();

            return $this->expenseCategoryRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching expense categories-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific expense category by ID
     *
     * @param int $expenseCategoryId
     * @return ExpenseCategory
     * @throws Exception
     */
    public function show(int $expenseCategoryId): ExpenseCategory
    {
        try {
            return $this->expenseCategoryRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                expenseCategoryId: $expenseCategoryId
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an expense category-(service): '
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
            $expenseCategoryData['tenant_id'] = TenantContextHelper::requireTenantId();
            $expenseCategoryData['name'] = trim($expenseCategoryData['name']);
            $expenseCategoryData['is_active'] = $expenseCategoryData['is_active'] ?? ExpenseCategoryConstant::ACTIVE;
            $expenseCategoryData['created_by'] = Auth::id() ?? null;

            return $this->expenseCategoryRepository->store($expenseCategoryData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating an expense category-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the expense category
     *
     * @param int $expenseCategoryId
     * @param array $expenseCategoryData
     * @return ExpenseCategory
     * @throws Exception
     */
    public function update(int $expenseCategoryId, array $expenseCategoryData): ExpenseCategory
    {
        try {
            $expenseCategory = $this->expenseCategoryRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                expenseCategoryId: $expenseCategoryId
            );

            $expenseCategoryData['name'] = trim($expenseCategoryData['name']);
            $expenseCategoryData['is_active'] = $expenseCategoryData['is_active'] ?? ExpenseCategoryConstant::ACTIVE;
            $expenseCategoryData['updated_by'] = Auth::id() ?? null;

            return $this->expenseCategoryRepository->update($expenseCategory, $expenseCategoryData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the expense category-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the expense category
     *
     * @param int $expenseCategoryId
     * @return bool
     * @throws Exception
     */
    public function destroy(int $expenseCategoryId): bool
    {
        try {
            $expenseCategory = $this->expenseCategoryRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                expenseCategoryId: $expenseCategoryId
            );

            $expenseCount = $this->expenseCategoryRepository->countExpensesUsing($expenseCategory->id);

            if ($expenseCount > 0) {
                throw ValidationException::withMessages([
                    'expenses' => $expenseCategory->name . ' has ' . $expenseCount
                        . ($expenseCount === 1 ? ' expense' : ' expenses') . '. Mark it inactive instead.',
                ]);
            }

            return $this->expenseCategoryRepository->destroy($expenseCategory);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the expense category-(service): '
            );

            throw $exception;
        }
    }
}
