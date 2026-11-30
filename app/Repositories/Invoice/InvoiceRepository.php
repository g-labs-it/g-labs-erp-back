<?php

namespace App\Repositories\Invoice;

use App\Helpers\ApiExceptionHelper;
use App\Helpers\PhoneNumberHelper;
use App\Models\Invoice;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class InvoiceRepository
{
    /**
     *
     * Summary: Retrieve all invoices with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = Invoice::with([
                'order:id,customer_id,code,status,delivery_method,payment_method,payment_status,'
                    . 'recipient_name,total,paid_amount',
                'order.customer:id,code,name',
                'order.quotation:id,order_id,code,status,valid_until',
                'createdBy:id,name',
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

                        case 'payment_status':
                            $query->whereHas('order', function ($orderQuery) use ($filterValue) {
                                $orderQuery->where('payment_status', '=', $filterValue);
                            });
                            break;

                        case 'date_from':
                            $query->whereDate('issued_at', '>=', $filterValue);
                            break;

                        case 'date_to':
                            $query->whereDate('issued_at', '<=', $filterValue);
                            break;

                        case 'search':
                            $phone = PhoneNumberHelper::normalize($filterValue);

                            $query->where(function ($q) use ($filterValue, $phone) {
                                $q->where('code', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhereHas('order', function ($orderQuery) use ($filterValue, $phone) {
                                        $orderQuery->where('code', 'LIKE', '%' . $filterValue . '%')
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
                                            $orderQuery->orWhere('recipient_phone', 'LIKE', '%' . $phone . '%');
                                        }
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
                message: 'An error occurred while fetching invoices-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific invoice by ID
     *
     * @param int $tenantId
     * @param int $invoiceId
     * @return Invoice
     * @throws Exception
     */
    public function show(int $tenantId, int $invoiceId): Invoice
    {
        try {
            return Invoice::where('tenant_id', '=', $tenantId)->findOrFail($invoiceId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an invoice-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve the invoice for an order
     *
     * @param int $orderId
     * @return Invoice|null
     * @throws Exception
     */
    public function showByOrder(int $orderId): Invoice|null
    {
        try {
            return Invoice::where('order_id', '=', $orderId)->first();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an invoice-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new invoice
     *
     * @param array $invoiceData
     * @return Invoice
     * @throws Exception
     */
    public function store(array $invoiceData): Invoice
    {
        try {
            $invoice = new Invoice();
            $invoice->tenant_id = $invoiceData['tenant_id'];
            $invoice->order_id = $invoiceData['order_id'];
            $invoice->issued_at = $invoiceData['issued_at'];
            $invoice->created_by = $invoiceData['created_by'];
            $invoice->save();

            return $invoice;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating an invoice-(repository): '
            );

            throw $exception;
        }
    }
}
