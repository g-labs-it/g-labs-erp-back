<?php

namespace App\Repositories\SupplierBill;

use App\Constants\ProductionOrderConstant;
use App\Helpers\ApiExceptionHelper;
use App\Models\ProductionOrderCost;
use App\Models\SupplierBill;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class SupplierBillRepository
{
    /**
     *
     * Summary: Retrieve all supplier bills with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = SupplierBill::with([
                'supplier:id,code,name,phone,deleted_at',
                'createdBy:id,name',
            ])->withCount('lines')->orderBy('id', 'DESC');

            if ($search) {
                foreach ($search as $filterKey => $filterValue) {
                    if ($filterValue === null || $filterValue === '') {
                        continue;
                    }

                    switch ($filterKey) {
                        case 'tenant_id':
                            $query->where('tenant_id', '=', $filterValue);
                            break;

                        case 'supplier_id':
                            $query->where('supplier_id', '=', $filterValue);
                            break;

                        case 'status':
                            $query->where('status', '=', $filterValue);
                            break;

                        case 'payment_status':
                            $query->whereIn('payment_status', (array)$filterValue);
                            break;

                        case 'date_from':
                            $query->whereDate('bill_date', '>=', $filterValue);
                            break;

                        case 'date_to':
                            $query->whereDate('bill_date', '<=', $filterValue);
                            break;

                        case 'search':
                            $query->where(function ($q) use ($filterValue) {
                                $q->where('code', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhereHas('supplier', function ($supplierQuery) use ($filterValue) {
                                        $supplierQuery->withTrashed()
                                            ->where(function ($supplierWhere) use ($filterValue) {
                                                $supplierWhere->where('code', 'LIKE', '%' . $filterValue . '%')
                                                    ->orWhere('name', 'LIKE', '%' . $filterValue . '%');
                                            });
                                    })
                                    ->orWhereHas('lines.productionOrder', function ($productionOrderQuery) use ($filterValue) {
                                        $productionOrderQuery->withTrashed()
                                            ->where('code', 'LIKE', '%' . $filterValue . '%');
                                    });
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
                message: 'An error occurred while fetching supplier bills-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific supplier bill of a tenant by ID
     *
     * @param int $tenantId
     * @param int $supplierBillId
     * @return SupplierBill
     * @throws Exception
     */
    public function show(int $tenantId, int $supplierBillId): SupplierBill
    {
        try {
            return SupplierBill::where('tenant_id', '=', $tenantId)->findOrFail($supplierBillId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a supplier bill-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new supplier bill
     *
     * @param array $supplierBillData
     * @return SupplierBill
     * @throws Exception
     */
    public function store(array $supplierBillData): SupplierBill
    {
        try {
            $supplierBill = new SupplierBill();
            $supplierBill->tenant_id = $supplierBillData['tenant_id'];
            $supplierBill->supplier_id = $supplierBillData['supplier_id'];
            $supplierBill->bill_date = $supplierBillData['bill_date'];
            $supplierBill->status = $supplierBillData['status'];
            $supplierBill->total = $supplierBillData['total'];
            $supplierBill->payment_status = $supplierBillData['payment_status'];
            $supplierBill->remarks = $supplierBillData['remarks'] ?? null;
            $supplierBill->created_by = $supplierBillData['created_by'];
            $supplierBill->save();

            return $supplierBill;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a supplier bill-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the supplier bill
     *
     * @param SupplierBill $supplierBill
     * @param array $supplierBillData
     * @return SupplierBill
     * @throws Exception
     */
    public function update(SupplierBill $supplierBill, array $supplierBillData): SupplierBill
    {
        try {
            if (isset($supplierBillData['bill_date'])) $supplierBill->bill_date = $supplierBillData['bill_date'];
            if (array_key_exists('remarks', $supplierBillData)) $supplierBill->remarks = $supplierBillData['remarks'];
            if (isset($supplierBillData['status'])) $supplierBill->status = $supplierBillData['status'];
            if (isset($supplierBillData['paid_amount'])) $supplierBill->paid_amount = $supplierBillData['paid_amount'];
            if (isset($supplierBillData['payment_status'])) $supplierBill->payment_status =
                $supplierBillData['payment_status'];
            if (array_key_exists('cancelled_at', $supplierBillData)) $supplierBill->cancelled_at =
                $supplierBillData['cancelled_at'];
            $supplierBill->updated_by = $supplierBillData['updated_by'];
            $supplierBill->save();

            return $supplierBill;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the supplier bill-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the supplier bill
     *
     * @param SupplierBill $supplierBill
     * @return bool
     * @throws Exception
     */
    public function destroy(SupplierBill $supplierBill): bool
    {
        try {
            return (bool)$supplierBill->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the supplier bill-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: A supplier's production steps that are done, owed and on no bill yet, on production
     * orders in progress or completed, oldest order first. With $productionOrderCostIds, only those
     * steps, locked until the transaction ends
     *
     * @param int $tenantId
     * @param int $supplierId
     * @param array<int, int>|null $productionOrderCostIds
     * @return Collection
     * @throws Exception
     */
    public function unbilledSteps(int $tenantId, int $supplierId, array|null $productionOrderCostIds = null): Collection
    {
        try {
            $query = ProductionOrderCost::with([
                'productionOrder:id,code,product_variant_id,quantity,status',
                'productionOrder.productVariant:id,product_id,sku,name,deleted_at',
                'productionOrder.productVariant.product:id,name,unit,deleted_at',
                'costType:id,name',
            ])
                ->where('supplier_id', '=', $supplierId)
                ->whereNotNull('done_date')
                ->whereNull('supplier_bill_id')
                ->whereHas('productionOrder', fn(Builder $productionOrderQuery) => $productionOrderQuery
                    ->where('tenant_id', '=', $tenantId)
                    ->whereIn('status', ProductionOrderConstant::BILLABLE_STATUSES))
                ->orderBy('production_order_id')
                ->orderBy('position');

            if ($productionOrderCostIds !== null) {
                $query->whereIn('id', $productionOrderCostIds)->lockForUpdate();
            }

            return $query->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching unbilled production steps-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Put production steps on a bill, or take a bill's steps off it (null), so they can be
     * billed again
     *
     * @param array<int, int> $productionOrderCostIds
     * @param int|null $supplierBillId
     * @return void
     * @throws Exception
     */
    public function setStepsBill(array $productionOrderCostIds, int|null $supplierBillId): void
    {
        try {
            ProductionOrderCost::whereIn('id', $productionOrderCostIds)->update(['supplier_bill_id' => $supplierBillId]);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the steps of a supplier bill-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The IDs of the production steps on a bill
     *
     * @param int $supplierBillId
     * @return array<int, int>
     * @throws Exception
     */
    public function stepIdsFor(int $supplierBillId): array
    {
        try {
            return ProductionOrderCost::where('supplier_bill_id', '=', $supplierBillId)->pluck('id')->all();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching the steps of a supplier bill-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a supplier bill and lock it until the transaction ends
     *
     * @param int $tenantId
     * @param int $supplierBillId
     * @return SupplierBill
     * @throws Exception
     */
    public function showForUpdate(int $tenantId, int $supplierBillId): SupplierBill
    {
        try {
            return SupplierBill::where('tenant_id', '=', $tenantId)
                ->lockForUpdate()
                ->findOrFail($supplierBillId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a supplier bill-(repository): '
            );

            throw $exception;
        }
    }
}
