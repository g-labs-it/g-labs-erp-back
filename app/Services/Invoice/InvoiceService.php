<?php

namespace App\Services\Invoice;

use App\Constants\InvoiceConstant;
use App\Constants\OrderConstant;
use App\Constants\TenantSettingConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\Invoice;
use App\Repositories\Invoice\InvoiceRepository;
use App\Repositories\Order\OrderRepository;
use App\Repositories\TenantSetting\TenantSettingRepository;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use finfo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class InvoiceService
{
    protected InvoiceRepository $invoiceRepository;
    protected OrderRepository $orderRepository;
    protected TenantSettingRepository $tenantSettingRepository;

    /**
     * @param InvoiceRepository $invoiceRepository
     * @param OrderRepository $orderRepository
     * @param TenantSettingRepository $tenantSettingRepository
     */
    public function __construct(
        InvoiceRepository       $invoiceRepository,
        OrderRepository         $orderRepository,
        TenantSettingRepository $tenantSettingRepository
    )
    {
        $this->invoiceRepository = $invoiceRepository;
        $this->orderRepository = $orderRepository;
        $this->tenantSettingRepository = $tenantSettingRepository;
    }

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
            $search = $search ?? [];
            $search['tenant_id'] = TenantContextHelper::requireTenantId();

            return $this->invoiceRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching invoices-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new invoice
     *
     * @param int $orderId
     * @return Invoice
     * @throws Throwable
     */
    public function store(int $orderId): Invoice
    {
        try {
            DB::beginTransaction();

            $tenantId = TenantContextHelper::requireTenantId();

            $order = $this->orderRepository->showForUpdate(
                tenantId: $tenantId,
                orderId: $orderId
            );

            $invoice = $this->invoiceRepository->showByOrder($order->id);

            if (!$invoice) {
                if (in_array($order->status, OrderConstant::PAYMENT_CLOSED_STATUSES, true)) {
                    throw ValidationException::withMessages([
                        'status' => 'A ' . strtolower(OrderConstant::STATUSES[$order->status])
                            . ' order can\'t be invoiced.',
                    ]);
                }

                $invoice = $this->invoiceRepository->store([
                    'tenant_id' => $tenantId,
                    'order_id' => $order->id,
                    'issued_at' => now(TenantSettingConstant::DEFAULT_TIMEZONE)->toDateString(),
                    'created_by' => Auth::id() ?? null,
                ]);
            }

            DB::commit();

            return $invoice;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating an invoice-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: View or download the invoice PDF
     *
     * @param int $invoiceId
     * @param bool $combineCustomizations
     * @return array{content: string, filename: string}
     * @throws Exception
     */
    public function pdf(int $invoiceId, bool $combineCustomizations = false): array
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();

            $invoice = $this->invoiceRepository->show(
                tenantId: $tenantId,
                invoiceId: $invoiceId
            );

            $invoice->load([
                'tenant',
                'order.customer:id,name,phone,email,address,city',
                'order.items.customizations',
                'order.payments',
            ]);

            $tenantSetting = $this->tenantSettingRepository->show($tenantId);
            $currency = $tenantSetting->currency ?? TenantSettingConstant::DEFAULT_CURRENCY;

            $pdf = Pdf::loadView('pdf.invoice', [
                'combine' => $combineCustomizations,
                'invoice' => $invoice,
                'order' => $invoice->order,
                'tenant' => $invoice->tenant,
                'setting' => $tenantSetting,
                'currency' => InvoiceConstant::CURRENCY_SYMBOLS[$currency] ?? $currency,
                'themeColor' => $tenantSetting->invoice_color ?: InvoiceConstant::DEFAULT_COLOR,
                'logo' => $this->imageDataUri(
                    disk: 'public',
                    path: $invoice->tenant->logo
                ),
                'paidStamp' => $this->imageDataUri(
                    disk: null,
                    path: public_path('images/paid.jpg')
                ),
            ]);

            return [
                'content' => $pdf->output(),
                'filename' => $invoice->code . '.pdf',
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while generating an invoice PDF-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: An image as a data URI, so the PDF renderer needs no file access. Null when
     * there is no image.
     *
     * @param string|null $disk storage disk, or null for an absolute path
     * @param string|null $path
     * @return string|null
     */
    private function imageDataUri(string|null $disk, string|null $path): string|null
    {
        if (!$path) {
            return null;
        }

        if ($disk) {
            if (!Storage::disk($disk)->exists($path)) {
                return null;
            }

            $contents = Storage::disk($disk)->get($path);

        } else {
            if (!is_file($path)) {
                return null;
            }

            $contents = file_get_contents($path);
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($contents) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode($contents);
    }
}
