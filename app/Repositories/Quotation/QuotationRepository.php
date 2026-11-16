<?php

namespace App\Repositories\Quotation;

use App\Helpers\ApiExceptionHelper;
use App\Helpers\PhoneNumberHelper;
use App\Models\Quotation;
use App\Models\QuotationItem;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class QuotationRepository
{
    /**
     *
     * Summary: Retrieve all quotations with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = Quotation::with([
                'customer:id,code,name,phone',
                'order:id,code',
                'createdBy:id,name',
            ])->withCount('items')->orderBy('id', 'DESC');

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

                        case 'customer_id':
                            $query->where('customer_id', '=', $filterValue);
                            break;

                        case 'date_from':
                            $query->whereDate('created_at', '>=', $filterValue);
                            break;

                        case 'date_to':
                            $query->whereDate('created_at', '<=', $filterValue);
                            break;

                        case 'search':
                            $phone = PhoneNumberHelper::normalize($filterValue);

                            $query->where(function ($q) use ($filterValue, $phone) {
                                $q->where('code', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhereHas('customer', function ($customerQuery) use ($filterValue, $phone) {
                                        $customerQuery->where('code', 'LIKE', '%' . $filterValue . '%')
                                            ->orWhere('name', 'LIKE', '%' . $filterValue . '%');

                                        if ($phone !== null) {
                                            $customerQuery->orWhere('phone', 'LIKE', '%' . $phone . '%');
                                        }
                                    })
                                    ->orWhereHas('order', function ($orderQuery) use ($filterValue) {
                                        $orderQuery->where('code', 'LIKE', '%' . $filterValue . '%');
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
                message: 'An error occurred while fetching quotations-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific quotation by ID
     *
     * @param int $tenantId
     * @param int $quotationId
     * @return Quotation
     * @throws Exception
     */
    public function show(int $tenantId, int $quotationId): Quotation
    {
        try {
            return Quotation::where('tenant_id', '=', $tenantId)->findOrFail($quotationId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a quotation-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new quotation
     *
     * @param array $quotationData
     * @return Quotation
     * @throws Exception
     */
    public function store(array $quotationData): Quotation
    {
        try {
            $quotation = new Quotation();
            $quotation->tenant_id = $quotationData['tenant_id'];
            $quotation->customer_id = $quotationData['customer_id'];
            $quotation->status = $quotationData['status'];
            $quotation->valid_until = $quotationData['valid_until'] ?? null;
            $quotation->subtotal = $quotationData['subtotal'];
            $quotation->discount_type = $quotationData['discount_type'];
            $quotation->discount_value = $quotationData['discount_value'];
            $quotation->discount = $quotationData['discount'];
            $quotation->delivery_fee = $quotationData['delivery_fee'];
            $quotation->total = $quotationData['total'];
            $quotation->remarks = $quotationData['remarks'] ?? null;
            $quotation->created_by = $quotationData['created_by'];
            $quotation->save();

            return $quotation;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a quotation-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the quotation
     *
     * @param Quotation $quotation
     * @param array $quotationData
     * @return Quotation
     * @throws Exception
     */
    public function update(Quotation $quotation, array $quotationData): Quotation
    {
        try {
            if (isset($quotationData['customer_id'])) $quotation->customer_id = $quotationData['customer_id'];
            if (isset($quotationData['status'])) $quotation->status = $quotationData['status'];
            if (array_key_exists('valid_until', $quotationData)) $quotation->valid_until =
                $quotationData['valid_until'];
            if (isset($quotationData['subtotal'])) $quotation->subtotal = $quotationData['subtotal'];
            if (isset($quotationData['discount_type'])) $quotation->discount_type = $quotationData['discount_type'];
            if (isset($quotationData['discount_value'])) $quotation->discount_value = $quotationData['discount_value'];
            if (isset($quotationData['discount'])) $quotation->discount = $quotationData['discount'];
            if (isset($quotationData['delivery_fee'])) $quotation->delivery_fee = $quotationData['delivery_fee'];
            if (isset($quotationData['total'])) $quotation->total = $quotationData['total'];
            if (array_key_exists('remarks', $quotationData)) $quotation->remarks = $quotationData['remarks'];
            if (array_key_exists('order_id', $quotationData)) $quotation->order_id = $quotationData['order_id'];
            if (array_key_exists('converted_at', $quotationData)) $quotation->converted_at =
                $quotationData['converted_at'];
            $quotation->updated_by = $quotationData['updated_by'];
            $quotation->save();

            return $quotation;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the quotation-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the quotation
     *
     * @param Quotation $quotation
     * @return bool
     * @throws Exception
     */
    public function destroy(Quotation $quotation): bool
    {
        try {
            return (bool)$quotation->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the quotation-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific quotation by ID and lock its row until the transaction ends
     *
     * @param int $tenantId
     * @param int $quotationId
     * @return Quotation
     * @throws Exception
     */
    public function showForUpdate(int $tenantId, int $quotationId): Quotation
    {
        try {
            return Quotation::where('tenant_id', '=', $tenantId)
                ->lockForUpdate()
                ->findOrFail($quotationId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a quotation-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve the quotation converted to an order, if any, and lock its row
     *
     * @param int $orderId
     * @return Quotation|null
     * @throws Exception
     */
    public function showByOrder(int $orderId): Quotation|null
    {
        try {
            return Quotation::where('order_id', '=', $orderId)->lockForUpdate()->first();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a quotation-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve the items of a quotation
     *
     * @param int $quotationId
     * @return Collection
     * @throws Exception
     */
    public function itemsFor(int $quotationId): Collection
    {
        try {
            return QuotationItem::with('customizations')
                ->where('quotation_id', '=', $quotationId)
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching quotation items-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Save the quotation's items: rows with an id are updated, new rows are created and
     * items no longer listed are removed. Returns the saved items under the same keys as the list
     *
     * @param Quotation $quotation
     * @param array $quotationItems
     * @return array<int, QuotationItem>
     * @throws Exception
     */
    public function syncQuotationItems(Quotation $quotation, array $quotationItems): array
    {
        try {
            $savedItems = [];
            $keptItemIds = array_filter(array_column($quotationItems, 'id'));

            QuotationItem::where('quotation_id', '=', $quotation->id)
                ->whereNotIn('id', $keptItemIds)
                ->delete();

            foreach ($quotationItems as $key => $quotationItemData) {
                $quotationItem = empty($quotationItemData['id'])
                    ? new QuotationItem(['quotation_id' => $quotation->id])
                    : QuotationItem::where('quotation_id', '=', $quotation->id)->findOrFail($quotationItemData['id']);

                $quotationItem->product_variant_id = $quotationItemData['product_variant_id'];
                $quotationItem->product_name = $quotationItemData['product_name'];
                $quotationItem->variant_name = $quotationItemData['variant_name'] ?? null;
                $quotationItem->sku = $quotationItemData['sku'];
                $quotationItem->price_type = $quotationItemData['price_type'];
                $quotationItem->unit_price = $quotationItemData['unit_price'];
                $quotationItem->quantity = $quotationItemData['quantity'];
                $quotationItem->customization_total = $quotationItemData['customization_total'] ?? 0;
                $quotationItem->discount_type = $quotationItemData['discount_type'];
                $quotationItem->discount_value = $quotationItemData['discount_value'];
                $quotationItem->discount = $quotationItemData['discount'];
                $quotationItem->line_total = $quotationItemData['line_total'];
                $quotationItem->remarks = $quotationItemData['remarks'] ?? null;
                $quotationItem->position = $quotationItemData['position'];
                $quotationItem->save();

                $savedItems[$key] = $quotationItem;
            }

            return $savedItems;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while saving quotation items-(repository): '
            );

            throw $exception;
        }
    }
}
