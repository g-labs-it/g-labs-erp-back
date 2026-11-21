<?php

namespace App\Repositories\Order;

use App\Helpers\ApiExceptionHelper;
use App\Helpers\PhoneNumberHelper;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class OrderRepository
{
    /**
     *
     * Summary: Retrieve all orders with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = Order::with([
                'customer:id,code,name',
                'invoice:id,order_id,code',
                'quotation:id,order_id,code,status,valid_until',
            ])->withCount(['items', 'attachments'])->orderBy('id', 'DESC');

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

                        case 'delivery_method':
                            $query->where('delivery_method', '=', $filterValue);
                            break;

                        case 'payment_method':
                            $query->where('payment_method', '=', $filterValue);
                            break;

                        case 'payment_status':
                            $query->where('payment_status', '=', $filterValue);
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
                                    ->orWhere('courier_waybill', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhere('recipient_name', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhereHas('customer', function ($customerQuery) use ($filterValue) {
                                        $customerQuery->where(
                                            'code',
                                            'LIKE',
                                            '%' . $filterValue . '%'
                                        )
                                            ->orWhere('name', 'LIKE', '%' . $filterValue . '%');
                                    });

                                if ($phone !== null) {
                                    $q->orWhere('recipient_phone', 'LIKE', '%' . $phone . '%')
                                        ->orWhere(
                                            'recipient_phone_other',
                                            'LIKE', '%' . $phone . '%'
                                        );
                                }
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
                message: 'An error occurred while fetching orders-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific order by ID
     *
     * @param int $tenantId
     * @param int $orderId
     * @return Order
     * @throws Exception
     */
    public function show(int $tenantId, int $orderId): Order
    {
        try {
            return Order::where('tenant_id', '=', $tenantId)->findOrFail($orderId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an order-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new order
     *
     * @param array $orderData
     * @return Order
     * @throws Exception
     */
    public function store(array $orderData): Order
    {
        try {
            $order = new Order();
            $order->tenant_id = $orderData['tenant_id'];
            $order->customer_id = $orderData['customer_id'];
            $order->status = $orderData['status'];
            $order->delivery_method = $orderData['delivery_method'];
            $order->recipient_name = $orderData['recipient_name'];
            $order->recipient_phone = $orderData['recipient_phone'];
            $order->recipient_phone_other = $orderData['recipient_phone_other'] ?? null;
            $order->delivery_address = $orderData['delivery_address'] ?? null;
            $order->city = $orderData['city'] ?? null;
            $order->package_weight = $orderData['package_weight'] ?? null;
            $order->courier_waybill = $orderData['courier_waybill'] ?? null;
            $order->courier_booked_at = $orderData['courier_booked_at'] ?? null;
            $order->delivery_date = $orderData['delivery_date'] ?? null;
            $order->payment_method = $orderData['payment_method'];
            $order->payment_status = $orderData['payment_status'];
            $order->subtotal = $orderData['subtotal'];
            $order->discount_type = $orderData['discount_type'];
            $order->discount_value = $orderData['discount_value'];
            $order->discount = $orderData['discount'];
            $order->delivery_fee = $orderData['delivery_fee'];
            $order->total = $orderData['total'];
            $order->paid_amount = $orderData['paid_amount'];
            $order->cod_amount = $orderData['cod_amount'];
            $order->sold_at = $orderData['sold_at'] ?? null;
            $order->remarks = $orderData['remarks'] ?? null;
            $order->created_by = $orderData['created_by'];
            $order->save();

            return $order;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating an order-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the order
     *
     * @param Order $order
     * @param array $orderData
     * @return Order
     * @throws Exception
     */
    public function update(Order $order, array $orderData): Order
    {
        try {
            if (isset($orderData['customer_id'])) $order->customer_id = $orderData['customer_id'];
            if (isset($orderData['status'])) $order->status = $orderData['status'];
            if (isset($orderData['delivery_method'])) $order->delivery_method = $orderData['delivery_method'];
            if (isset($orderData['recipient_name'])) $order->recipient_name = $orderData['recipient_name'];
            if (isset($orderData['recipient_phone'])) $order->recipient_phone = $orderData['recipient_phone'];
            if (array_key_exists('recipient_phone_other', $orderData))
                $order->recipient_phone_other = $orderData['recipient_phone_other'];
            if (array_key_exists('delivery_address', $orderData))
                $order->delivery_address = $orderData['delivery_address'];
            if (array_key_exists('city', $orderData)) $order->city = $orderData['city'];
            if (array_key_exists('package_weight', $orderData)) $order->package_weight = $orderData['package_weight'];
            if (array_key_exists('courier_waybill', $orderData))
                $order->courier_waybill = $orderData['courier_waybill'];
            if (array_key_exists('courier_booked_at', $orderData))
                $order->courier_booked_at = $orderData['courier_booked_at'];
            if (array_key_exists('delivery_date', $orderData)) $order->delivery_date = $orderData['delivery_date'];
            if (isset($orderData['payment_method'])) $order->payment_method = $orderData['payment_method'];
            if (isset($orderData['payment_status'])) $order->payment_status = $orderData['payment_status'];
            if (isset($orderData['subtotal'])) $order->subtotal = $orderData['subtotal'];
            if (isset($orderData['discount_type'])) $order->discount_type = $orderData['discount_type'];
            if (isset($orderData['discount_value'])) $order->discount_value = $orderData['discount_value'];
            if (isset($orderData['discount'])) $order->discount = $orderData['discount'];
            if (isset($orderData['delivery_fee'])) $order->delivery_fee = $orderData['delivery_fee'];
            if (isset($orderData['total'])) $order->total = $orderData['total'];
            if (isset($orderData['paid_amount'])) $order->paid_amount = $orderData['paid_amount'];
            if (isset($orderData['cod_amount'])) $order->cod_amount = $orderData['cod_amount'];
            if (array_key_exists('sold_at', $orderData)) $order->sold_at = $orderData['sold_at'];
            if (array_key_exists('remarks', $orderData)) $order->remarks = $orderData['remarks'];
            $order->updated_by = $orderData['updated_by'];
            $order->save();

            return $order;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the order-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the order
     *
     * @param Order $order
     * @return bool
     * @throws Exception
     */
    public function destroy(Order $order): bool
    {
        try {
            return (bool)$order->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the order-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific order by ID and lock its row until the transaction ends
     *
     * @param int $tenantId
     * @param int $orderId
     * @return Order
     * @throws Exception
     */
    public function showForUpdate(int $tenantId, int $orderId): Order
    {
        try {
            return Order::where('tenant_id', '=', $tenantId)
                ->lockForUpdate()
                ->findOrFail($orderId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an order-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve the items of an order
     *
     * @param int $orderId
     * @return Collection
     * @throws Exception
     */
    public function itemsFor(int $orderId): Collection
    {
        try {
            return OrderItem::with('customizations')
                ->where('order_id', '=', $orderId)
                ->orderBy('position')
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching order items-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Make the order's items match the given list: items with an id are updated,
     * the rest are created, and items left out are removed. Returns the saved items under the
     * same keys as the list
     *
     * @param Order $order
     * @param array $orderItems
     * @return array<int, OrderItem>
     * @throws Exception
     */
    public function syncOrderItems(Order $order, array $orderItems): array
    {
        try {
            $savedItems = [];
            $keptItemIds = array_filter(array_column($orderItems, 'id'));

            OrderItem::where('order_id', '=', $order->id)
                ->whereNotIn('id', $keptItemIds)
                ->delete();

            foreach ($orderItems as $key => $orderItemData) {
                $orderItem = empty($orderItemData['id'])
                    ? new OrderItem(['order_id' => $order->id])
                    : OrderItem::where('order_id', '=', $order->id)->findOrFail($orderItemData['id']);

                $orderItem->product_variant_id = $orderItemData['product_variant_id'];
                $orderItem->product_name = $orderItemData['product_name'];
                $orderItem->variant_name = $orderItemData['variant_name'] ?? null;
                $orderItem->sku = $orderItemData['sku'];
                $orderItem->price_type = $orderItemData['price_type'];
                $orderItem->unit_price = $orderItemData['unit_price'];
                $orderItem->quantity = $orderItemData['quantity'];
                $orderItem->customization_total = $orderItemData['customization_total'] ?? 0;
                $orderItem->discount_type = $orderItemData['discount_type'];
                $orderItem->discount_value = $orderItemData['discount_value'];
                $orderItem->discount = $orderItemData['discount'];
                $orderItem->line_total = $orderItemData['line_total'];
                $orderItem->remarks = $orderItemData['remarks'] ?? null;
                $orderItem->position = $orderItemData['position'];
                $orderItem->save();

                $savedItems[$key] = $orderItem;
            }

            return $savedItems;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating an order items-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new order history
     *
     * @param array $orderStatusHistoryData
     * @return OrderStatusHistory
     * @throws Exception
     */
    public function storeStatusHistory(array $orderStatusHistoryData): OrderStatusHistory
    {
        try {
            $orderStatusHistory = new OrderStatusHistory();
            $orderStatusHistory->order_id = $orderStatusHistoryData['order_id'];
            $orderStatusHistory->from_status = $orderStatusHistoryData['from_status'] ?? null;
            $orderStatusHistory->to_status = $orderStatusHistoryData['to_status'];
            $orderStatusHistory->remarks = $orderStatusHistoryData['remarks'] ?? null;
            $orderStatusHistory->created_by = $orderStatusHistoryData['created_by'];
            $orderStatusHistory->save();

            return $orderStatusHistory;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating an order history-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve the given orders of a tenant with their items
     *
     * @param int $tenantId
     * @param array $orderIds
     * @return Collection
     * @throws Exception
     */
    public function labels(int $tenantId, array $orderIds): Collection
    {
        try {
            return Order::with('items:id,order_id,product_name,variant_name,quantity,position')
                ->where('tenant_id', '=', $tenantId)
                ->whereIn('id', $orderIds)
                ->orderBy('id', 'DESC')
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching orders for labels-(repository): '
            );

            throw $exception;
        }
    }
}
