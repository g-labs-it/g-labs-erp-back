<?php

namespace App\Http\Controllers\V1\Invoice;

use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Services\Invoice\InvoiceService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class InvoiceController extends Controller implements HasMiddleware
{
    protected InvoiceService $invoiceService;

    /**
     * @param InvoiceService $invoiceService
     */
    public function __construct(InvoiceService $invoiceService)
    {
        $this->invoiceService = $invoiceService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view invoice', only: ['index', 'pdf']),
            new Middleware('permission:create invoice', only: ['store']),
        ];
    }

    /**
     *
     * Summary: Retrieve all invoices with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'payment_status', 'date_from', 'date_to']);
            $perPage = $request->input('per_page') ?? null;

            $invoices = $this->invoiceService->index($search, $perPage);

            return $this->successResponse(
                data: $invoices,
                message: 'Invoices retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching invoices-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new invoice
     *
     * @param int $orderId
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(int $orderId): JsonResponse
    {
        try {
            Log::info('Store request received for invoice', [
                'order_id' => $orderId,
            ]);

            $invoice = $this->invoiceService->store($orderId);

            return $this->successResponse(
                data: $invoice,
                message: 'Invoice created successfully.',
                statusCode: $invoice->wasRecentlyCreated ? 201 : 200
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating an invoice-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: View or download the invoice PDF
     *
     * @param Request $request
     * @param int $invoiceId
     * @return Response|JsonResponse
     */
    public function pdf(Request $request, int $invoiceId): Response|JsonResponse
    {
        try {
            $invoicePdf = $this->invoiceService->pdf(
                invoiceId: $invoiceId,
                combineCustomizations: $request->boolean('combine')
            );

            $disposition = $request->boolean('download') ? 'attachment' : 'inline';

            return response($invoicePdf['content'], 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', $disposition . '; filename="' . $invoicePdf['filename'] . '"');

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while generating an invoice PDF-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
