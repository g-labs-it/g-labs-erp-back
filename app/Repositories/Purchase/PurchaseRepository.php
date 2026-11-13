<?php

namespace App\Repositories\Purchase;

use App\Helpers\ApiExceptionHelper;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class PurchaseRepository
{
    /**
     *
     * Summary: Retrieve all purchases with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = Purchase::with([
                'supplier:id,code,name,phone',
                'createdBy:id,name',
            ])->withCount([
                'items',
                'attachments',
            ])->orderBy('id', 'DESC');

            if ($search) {
                foreach ($search as $filterKey => $filterValue) {
                    if ($filterValue === null || $filterValue === '') {
                        continue;
                    }

                    switch ($filterKey) {
                        case 'tenant_id':
                            $query->where('tenant_id', '=', $filterValue);
                            break;

                        case 'status':
                            $query->whereIn('status', (array)$filterValue);
                            break;

                        case 'supplier_id':
                            $query->where('supplier_id', '=', $filterValue);
                            break;

                        case 'payment_status':
                            $query->where('payment_status', '=', $filterValue);
                            break;

                        case 'date_from':
                            $query->whereDate('purchase_date', '>=', $filterValue);
                            break;

                        case 'date_to':
                            $query->whereDate('purchase_date', '<=', $filterValue);
                            break;

                        case 'search':
                            $query->where(function ($q) use ($filterValue) {
                                $q->where('code', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhere('supplier_reference', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhereHas('supplier', function ($supplierQuery) use ($filterValue) {
                                        $supplierQuery->where('code', 'LIKE', '%' . $filterValue . '%')
                                            ->orWhere('name', 'LIKE', '%' . $filterValue . '%');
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
                message: 'An error occurred while fetching purchases-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific purchase by ID
     *
     * @param int $tenantId
     * @param int $purchaseId
     * @return Purchase
     * @throws Exception
     */
    public function show(int $tenantId, int $purchaseId): Purchase
    {
        try {
            return Purchase::where('tenant_id', '=', $tenantId)->findOrFail($purchaseId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a purchase-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new purchase
     *
     * @param array $purchaseData
     * @return Purchase
     * @throws Exception
     */
    public function store(array $purchaseData): Purchase
    {
        try {
            $purchase = new Purchase();
            $purchase->tenant_id = $purchaseData['tenant_id'];
            $purchase->supplier_id = $purchaseData['supplier_id'];
            $purchase->status = $purchaseData['status'];
            $purchase->purchase_date = $purchaseData['purchase_date'];
            $purchase->supplier_reference = $purchaseData['supplier_reference'] ?? null;
            $purchase->subtotal = $purchaseData['subtotal'];
            $purchase->discount_type = $purchaseData['discount_type'];
            $purchase->discount_value = $purchaseData['discount_value'];
            $purchase->discount = $purchaseData['discount'];
            $purchase->delivery_fee = $purchaseData['delivery_fee'];
            $purchase->total = $purchaseData['total'];
            $purchase->paid_amount = 0;
            $purchase->payment_status = $purchaseData['payment_status'];
            $purchase->received_at = $purchaseData['received_at'] ?? null;
            $purchase->remarks = $purchaseData['remarks'] ?? null;
            $purchase->created_by = $purchaseData['created_by'];
            $purchase->save();

            return $purchase;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a purchase-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the purchase
     *
     * @param Purchase $purchase
     * @param array $purchaseData
     * @return Purchase
     * @throws Exception
     */
    public function update(Purchase $purchase, array $purchaseData): Purchase
    {
        try {
            if (isset($purchaseData['supplier_id'])) $purchase->supplier_id = $purchaseData['supplier_id'];
            if (isset($purchaseData['status'])) $purchase->status = $purchaseData['status'];
            if (isset($purchaseData['purchase_date'])) $purchase->purchase_date = $purchaseData['purchase_date'];
            if (array_key_exists('supplier_reference', $purchaseData)) $purchase->supplier_reference =
                $purchaseData['supplier_reference'];
            if (isset($purchaseData['subtotal'])) $purchase->subtotal = $purchaseData['subtotal'];
            if (isset($purchaseData['discount_type'])) $purchase->discount_type = $purchaseData['discount_type'];
            if (isset($purchaseData['discount_value'])) $purchase->discount_value = $purchaseData['discount_value'];
            if (isset($purchaseData['discount'])) $purchase->discount = $purchaseData['discount'];
            if (isset($purchaseData['delivery_fee'])) $purchase->delivery_fee = $purchaseData['delivery_fee'];
            if (isset($purchaseData['total'])) $purchase->total = $purchaseData['total'];
            if (isset($purchaseData['paid_amount'])) $purchase->paid_amount = $purchaseData['paid_amount'];
            if (isset($purchaseData['payment_status'])) $purchase->payment_status = $purchaseData['payment_status'];
            if (array_key_exists('received_at', $purchaseData)) $purchase->received_at = $purchaseData['received_at'];
            if (array_key_exists('remarks', $purchaseData)) $purchase->remarks = $purchaseData['remarks'];
            $purchase->updated_by = $purchaseData['updated_by'];
            $purchase->save();

            return $purchase;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the purchase-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the purchase
     *
     * @param Purchase $purchase
     * @return bool
     * @throws Exception
     */
    public function destroy(Purchase $purchase): bool
    {
        try {
            return (bool)$purchase->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the purchase-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific purchase by ID and lock its row until the transaction ends
     *
     * @param int $tenantId
     * @param int $purchaseId
     * @return Purchase
     * @throws Exception
     */
    public function showForUpdate(int $tenantId, int $purchaseId): Purchase
    {
        try {
            return Purchase::where('tenant_id', '=', $tenantId)
                ->lockForUpdate()
                ->findOrFail($purchaseId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a purchase-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve the items of a purchase
     *
     * @param int $purchaseId
     * @return Collection
     * @throws Exception
     */
    public function itemsFor(int $purchaseId): Collection
    {
        try {
            return PurchaseItem::where('purchase_id', '=', $purchaseId)->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching purchase items-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Save the purchase's items: rows with an id are updated, new rows are created and
     * items no longer listed are removed
     *
     * @param Purchase $purchase
     * @param array $purchaseItems
     * @return void
     * @throws Exception
     */
    public function syncPurchaseItems(Purchase $purchase, array $purchaseItems): void
    {
        try {
            $keptItemIds = array_filter(array_column($purchaseItems, 'id'));

            PurchaseItem::where('purchase_id', '=', $purchase->id)
                ->whereNotIn('id', $keptItemIds)
                ->delete();

            foreach ($purchaseItems as $purchaseItemData) {
                $purchaseItem = empty($purchaseItemData['id'])
                    ? new PurchaseItem(['purchase_id' => $purchase->id])
                    : PurchaseItem::where('purchase_id', '=', $purchase->id)->findOrFail($purchaseItemData['id']);

                $purchaseItem->product_variant_id = $purchaseItemData['product_variant_id'] ?? null;
                $purchaseItem->raw_material_id = $purchaseItemData['raw_material_id'] ?? null;
                $purchaseItem->product_name = $purchaseItemData['product_name'];
                $purchaseItem->variant_name = $purchaseItemData['variant_name'] ?? null;
                $purchaseItem->sku = $purchaseItemData['sku'];
                $purchaseItem->unit_cost = $purchaseItemData['unit_cost'];
                $purchaseItem->quantity = $purchaseItemData['quantity'];
                $purchaseItem->line_total = $purchaseItemData['line_total'];
                $purchaseItem->position = $purchaseItemData['position'];
                $purchaseItem->save();
            }

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while saving purchase items-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Save the landed unit cost of a purchase item
     *
     * @param PurchaseItem $purchaseItem
     * @param float $landedCost
     * @return PurchaseItem
     * @throws Exception
     */
    public function updateItemLandedCost(PurchaseItem $purchaseItem, float $landedCost): PurchaseItem
    {
        try {
            $purchaseItem->landed_cost = $landedCost;
            $purchaseItem->save();

            return $purchaseItem;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the purchase item cost-(repository): '
            );

            throw $exception;
        }
    }
}
