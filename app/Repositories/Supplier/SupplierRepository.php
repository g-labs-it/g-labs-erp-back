<?php

namespace App\Repositories\Supplier;

use App\Constants\ProductionOrderConstant;
use App\Constants\PurchaseConstant;
use App\Constants\SupplierBillConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\PhoneNumberHelper;
use App\Models\Supplier;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SupplierRepository
{
    /**
     *
     * Summary: Retrieve all suppliers with pagination, each with what is still owed to it
     * (balance_due: total less payments of its received purchases and of its active supplier bills),
     * and unbilled_amount: what its production steps marked done are owed but not billed yet
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = Supplier::with([
                'createdBy:id,name',
                'updatedBy:id,name',
            ])->withSum([
                'purchases as balance_due' => fn($purchaseQuery) => $purchaseQuery
                    ->where('status', '=', PurchaseConstant::STATUS_RECEIVED),
            ], DB::raw('total - paid_amount'))->withSum([
                'supplierBills as bills_due' => fn($billQuery) => $billQuery
                    ->where('status', '=', SupplierBillConstant::STATUS_ACTIVE),
            ], DB::raw('total - paid_amount'))->withSum([
                'productionOrderCosts as unbilled_amount' => fn($costQuery) => $costQuery
                    ->whereNotNull('done_date')
                    ->whereNull('supplier_bill_id')
                    ->whereHas('productionOrder', fn($productionOrderQuery) => $productionOrderQuery
                        ->whereIn('status', ProductionOrderConstant::BILLABLE_STATUSES)),
            ], 'owed_amount')->orderBy('id', 'DESC');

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

                        case 'type':
                            $query->where('type', '=', $filterValue);
                            break;

                        case 'search':
                            $phone = PhoneNumberHelper::normalize($filterValue);

                            $query->where(function ($q) use ($filterValue, $phone) {
                                $q->where('code', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhere('name', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhere('contact_person', 'LIKE', '%' . $filterValue . '%')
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

            $suppliers = $perPage === null ? $query->get() : $query->paginate($perPage);

            ($perPage === null ? $suppliers : $suppliers->getCollection())->each(function (Supplier $supplier) {
                $supplier->balance_due = round((float)$supplier->balance_due + (float)$supplier->bills_due, 2);
                $supplier->unbilled_amount = round((float)$supplier->unbilled_amount, 2);
                unset($supplier->bills_due);
            });

            return $suppliers;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching suppliers-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific supplier by ID
     *
     * @param int $tenantId
     * @param int $supplierId
     * @return Supplier
     * @throws Exception
     */
    public function show(int $tenantId, int $supplierId): Supplier
    {
        try {
            return Supplier::with([
                'createdBy:id,name',
                'updatedBy:id,name',
            ])->where('tenant_id', '=', $tenantId)->findOrFail($supplierId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a supplier-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new supplier
     *
     * @param array $supplierData
     * @return Supplier
     * @throws Exception
     */
    public function store(array $supplierData): Supplier
    {
        try {
            $supplier = new Supplier();
            $supplier->tenant_id = $supplierData['tenant_id'];
            $supplier->name = $supplierData['name'];
            $supplier->type = $supplierData['type'];
            $supplier->contact_person = $supplierData['contact_person'] ?? null;
            $supplier->phone = $supplierData['phone'] ?? null;
            $supplier->phone_other = $supplierData['phone_other'] ?? null;
            $supplier->email = $supplierData['email'] ?? null;
            $supplier->address = $supplierData['address'] ?? null;
            $supplier->city = $supplierData['city'] ?? null;
            $supplier->remarks = $supplierData['remarks'] ?? null;
            $supplier->is_active = $supplierData['is_active'];
            $supplier->created_by = $supplierData['created_by'];
            $supplier->save();

            return $supplier;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a supplier-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the supplier
     *
     * @param Supplier $supplier
     * @param array $supplierData
     * @return Supplier
     * @throws Exception
     */
    public function update(Supplier $supplier, array $supplierData): Supplier
    {
        try {
            if (isset($supplierData['name'])) $supplier->name = $supplierData['name'];
            if (isset($supplierData['type'])) $supplier->type = $supplierData['type'];
            if (array_key_exists('contact_person', $supplierData)) $supplier->contact_person =
                $supplierData['contact_person'];
            if (array_key_exists('phone', $supplierData)) $supplier->phone = $supplierData['phone'];
            if (array_key_exists('phone_other', $supplierData)) $supplier->phone_other =
                $supplierData['phone_other'];
            if (array_key_exists('email', $supplierData)) $supplier->email = $supplierData['email'];
            if (array_key_exists('address', $supplierData)) $supplier->address = $supplierData['address'];
            if (array_key_exists('city', $supplierData)) $supplier->city = $supplierData['city'];
            if (array_key_exists('remarks', $supplierData)) $supplier->remarks = $supplierData['remarks'];
            if (isset($supplierData['is_active'])) $supplier->is_active = $supplierData['is_active'];
            $supplier->updated_by = $supplierData['updated_by'];
            $supplier->save();

            return $supplier;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the supplier-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the supplier
     *
     * @param Supplier $supplier
     * @return bool
     * @throws Exception
     */
    public function destroy(Supplier $supplier): bool
    {
        try {
            return (bool)$supplier->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the supplier-(repository): '
            );

            throw $exception;
        }
    }
}
