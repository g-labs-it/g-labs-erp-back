<?php

namespace App\Http\Controllers\V1\Quotation;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Quotation\StoreQuotationRequest;
use App\Http\Requests\Quotation\UpdateQuotationRequest;
use App\Http\Requests\Quotation\UpdateQuotationStatusRequest;
use App\Services\Quotation\QuotationService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class QuotationController extends Controller implements HasMiddleware
{
    protected QuotationService $quotationService;

    /**
     * @param QuotationService $quotationService
     */
    public function __construct(QuotationService $quotationService)
    {
        $this->quotationService = $quotationService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view quotation', only: ['index', 'show', 'pdf']),
            new Middleware('permission:create quotation', only: ['store']),
            new Middleware('permission:edit quotation', only: ['update', 'updateStatus']),
            new Middleware('permission:delete quotation', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all quotations with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'status', 'customer_id', 'date_from', 'date_to']);
            $perPage = $request->input('per_page') ?? null;

            $quotations = $this->quotationService->index($search, $perPage);

            return $this->successResponse(
                data: $quotations,
                message: 'Quotations retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching quotations-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific quotation by ID
     *
     * @param int $quotationId
     * @return JsonResponse
     */
    public function show(int $quotationId): JsonResponse
    {
        try {
            $quotation = $this->quotationService->show($quotationId);

            return $this->successResponse(
                data: $quotation,
                message: 'Quotation retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a quotation-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new quotation
     *
     * @param StoreQuotationRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreQuotationRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for quotation', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $quotation = $this->quotationService->store($request->validated());

            return $this->successResponse(
                data: $quotation,
                message: 'Quotation created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a quotation-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the quotation
     *
     * @param UpdateQuotationRequest $request
     * @param int $quotationId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateQuotationRequest $request, int $quotationId): JsonResponse
    {
        try {
            Log::info('Update request received for quotation: ' . $quotationId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $quotation = $this->quotationService->update($quotationId, $request->validated());

            return $this->successResponse(
                data: $quotation,
                message: 'Quotation updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the quotation-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the quotation
     *
     * @param int $quotationId
     * @return JsonResponse
     * @throws Throwable
     */
    public function destroy(int $quotationId): JsonResponse
    {
        try {
            Log::info('Quotation delete request received: ' . $quotationId);

            $this->quotationService->destroy($quotationId);

            return $this->successResponse(
                message: 'Quotation deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the quotation-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: View or download the quotation PDF
     *
     * @param Request $request
     * @param int $quotationId
     * @return Response|JsonResponse
     */
    public function pdf(Request $request, int $quotationId): Response|JsonResponse
    {
        try {
            $quotationPdf = $this->quotationService->pdf(
                quotationId: $quotationId,
                combineCustomizations: $request->boolean('combine')
            );

            $disposition = $request->boolean('download') ? 'attachment' : 'inline';

            return response($quotationPdf['content'], 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', $disposition . '; filename="' . $quotationPdf['filename'] . '"');

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while generating a quotation PDF-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the quotation status
     *
     * @param UpdateQuotationStatusRequest $request
     * @param int $quotationId
     * @return JsonResponse
     * @throws Throwable
     */
    public function updateStatus(UpdateQuotationStatusRequest $request, int $quotationId): JsonResponse
    {
        try {
            Log::info('Update request received for quotation status: ' . $quotationId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $quotation = $this->quotationService->updateStatus($quotationId, $request->validated());

            return $this->successResponse(
                data: $quotation,
                message: 'Quotation status updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the quotation status-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
