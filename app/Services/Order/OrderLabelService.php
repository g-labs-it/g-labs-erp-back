<?php

namespace App\Services\Order;

use App\Constants\InvoiceConstant;
use App\Constants\OrderConstant;
use App\Constants\TenantSettingConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\Order;
use App\Models\Tenant;
use App\Repositories\Order\OrderRepository;
use App\Repositories\TenantSetting\TenantSettingRepository;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use finfo;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Storage;
use Picqer\Barcode\Exceptions\BarcodeException;
use Picqer\Barcode\Renderers\PngRenderer;
use Picqer\Barcode\Types\TypeCode128;

class OrderLabelService
{
    protected OrderRepository $orderRepository;
    protected TenantSettingRepository $tenantSettingRepository;

    /**
     * @param OrderRepository $orderRepository
     * @param TenantSettingRepository $tenantSettingRepository
     */
    public function __construct(
        OrderRepository         $orderRepository,
        TenantSettingRepository $tenantSettingRepository
    )
    {
        $this->orderRepository = $orderRepository;
        $this->tenantSettingRepository = $tenantSettingRepository;
    }

    /**
     *
     * Summary: View or download the courier labels of the selected orders as a PDF
     *
     * @param array $orderIds
     * @return array{content: string, filename: string}
     * @throws Exception
     */
    public function pdf(array $orderIds): array
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();

            $orders = $this->orderRepository->labels(
                tenantId: $tenantId,
                orderIds: $orderIds
            );

            if ($orders->isEmpty()) {
                throw new ModelNotFoundException('No orders found to print.');
            }

            $tenant = Tenant::findOrFail($tenantId);
            $tenantSetting = $this->tenantSettingRepository->show($tenantId);
            $currency = $tenantSetting->currency ?? TenantSettingConstant::DEFAULT_CURRENCY;

            $labels = $orders->map(fn(Order $order) => [
                'order' => $order,
                'isCourier' => in_array($order->delivery_method, OrderConstant::COURIER_DELIVERY_METHODS),
                'barcodeText' => $order->courier_waybill ?: $order->code,
                'barcode' => $this->barcodeDataUri($order->courier_waybill ?: $order->code),
                'description' => $this->parcelDescription($order),
            ]);

            $pdf = Pdf::loadView('pdf.order-labels', [
                'labels' => $labels,
                'tenant' => $tenant,
                'currency' => InvoiceConstant::CURRENCY_SYMBOLS[$currency] ?? $currency,
                'logo' => $this->logoDataUri($tenant->logo),
            ])->setPaper('a4');

            return [
                'content' => $pdf->output(),
                'filename' => 'order-labels-'
                    . now(TenantSettingConstant::DEFAULT_TIMEZONE)->format('Y-m-d-His') . '.pdf',
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while generating order labels-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The order's items as one line for the label, e.g. "Mug - Red x 2, Card x 1"
     *
     * @param Order $order
     * @return string
     */
    private function parcelDescription(Order $order): string
    {
        $description = $order->items
            ->map(fn($item) => trim($item->product_name . ($item->variant_name ? ' - ' . $item->variant_name : ''))
                . ' x ' . (float)$item->quantity)
            ->implode(', ');

        return mb_strimwidth($description, 0, 120, '...');
    }

    /**
     *
     * Summary: A Code 128 barcode of the given text as a PNG data URI
     *
     * @param string $text
     * @return string
     * @throws BarcodeException
     */
    private function barcodeDataUri(string $text): string
    {
        $barcode = (new TypeCode128())->getBarcode($text);
        $png = (new PngRenderer())->render($barcode, $barcode->getWidth() * 2, 60);

        return 'data:image/png;base64,' . base64_encode($png);
    }

    /**
     *
     * Summary: The tenant's logo as a data URI, so the PDF renderer needs no file access. Null when
     * the tenant has no logo or the file is missing
     *
     * @param string|null $path
     * @return string|null
     */
    private function logoDataUri(string|null $path): string|null
    {
        if (!$path || !Storage::disk('public')->exists($path)) {
            return null;
        }

        $contents = Storage::disk('public')->get($path);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($contents) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode($contents);
    }
}
