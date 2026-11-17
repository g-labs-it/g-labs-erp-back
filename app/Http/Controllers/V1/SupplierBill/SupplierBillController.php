<?php

namespace App\Http\Controllers\V1\SupplierBill;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierBill\StoreSupplierBillRequest;
use App\Http\Requests\SupplierBill\UpdateSupplierBillRequest;
use App\Services\SupplierBill\SupplierBillService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class SupplierBillController extends Controller implements HasMiddleware
{
    protected SupplierBillService $supplierBillService;

    /**
     * @param SupplierBillService $supplierBillService
     */
    public function __construct(SupplierBillService $supplierBillService)
    {
        $this->supplierBillService = $supplierBillService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view supplier bill', only: ['index', 'show', 'unbilled', 'pdf']),
            new Middleware('permission:create supplier bill', only: ['store']),
            new Middleware('permission:edit supplier bill', only: ['update', 'cancel']),
            new Middleware('permission:delete supplier bill', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all supplier bills with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'supplier_id', 'status', 'payment_status', 'date_from', 'date_to']);
            $perPage = $request->input('per_page') ?? null;

            $supplierBills = $this->supplierBillService->index($search, $perPage);

            return $this->successResponse(
                data: $supplierBills,
                message: 'Supplier bills retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching supplier bills-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific supplier bill by ID
     *
     * @param int $supplierBillId
     * @return JsonResponse
     */
    public function show(int $supplierBillId): JsonResponse
    {
        try {
            $supplierBill = $this->supplierBillService->show($supplierBillId);

            return $this->successResponse(
                data: $supplierBill,
                message: 'Supplier bill retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a supplier bill-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new supplier bill
     *
     * @param StoreSupplierBillRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreSupplierBillRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for supplier bill', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $supplierBill = $this->supplierBillService->store($request->validated());

            return $this->successResponse(
                data: $supplierBill,
                message: 'Supplier bill created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a supplier bill-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the supplier bill
     *
     * @param UpdateSupplierBillRequest $request
     * @param int $supplierBillId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateSupplierBillRequest $request, int $supplierBillId): JsonResponse
    {
        try {
            Log::info('Update request received for supplier bill: ' . $supplierBillId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $supplierBill = $this->supplierBillService->update($supplierBillId, $request->validated());

            return $this->successResponse(
                data: $supplierBill,
                message: 'Supplier bill updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the supplier bill-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the supplier bill
     *
     * @param int $supplierBillId
     * @return JsonResponse
     */
    public function destroy(int $supplierBillId): JsonResponse
    {
        try {
            Log::info('Supplier bill delete request received: ' . $supplierBillId);

            $this->supplierBillService->destroy($supplierBillId);

            return $this->successResponse(
                message: 'Supplier bill deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the supplier bill-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a supplier's done production steps that are not billed yet
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function unbilled(Request $request): JsonResponse
    {
        try {
            $steps = $this->supplierBillService->unbilledSteps((int)$request->input('supplier_id'));

            return $this->successResponse(
                data: $steps,
                message: 'Unbilled steps retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching unbilled production steps-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Cancel a supplier bill, freeing its steps to be billed again
     *
     * @param int $supplierBillId
     * @return JsonResponse
     * @throws Throwable
     */
    public function cancel(int $supplierBillId): JsonResponse
    {
        try {
            Log::info('Cancel request received for supplier bill: ' . $supplierBillId);

            $supplierBill = $this->supplierBillService->cancel($supplierBillId);

            return $this->successResponse(
                data: $supplierBill,
                message: 'Supplier bill cancelled successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while cancelling the supplier bill-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Download or view a supplier bill as a PDF
     *
     * @param Request $request
     * @param int $supplierBillId
     * @return Response|JsonResponse
     */
    public function pdf(Request $request, int $supplierBillId): Response|JsonResponse
    {
        try {
            $supplierBillPdf = $this->supplierBillService->pdf($supplierBillId);

            $disposition = $request->boolean('download') ? 'attachment' : 'inline';

            return response($supplierBillPdf['content'], 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', $disposition . '; filename="' . $supplierBillPdf['filename'] . '"');

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while generating a supplier bill PDF-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
