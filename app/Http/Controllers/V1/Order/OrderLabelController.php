<?php

namespace App\Http\Controllers\V1\Order;

use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\PrintOrderLabelsRequest;
use App\Services\Order\OrderLabelService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;

class OrderLabelController extends Controller implements HasMiddleware
{
    protected OrderLabelService $orderLabelService;

    /**
     * @param OrderLabelService $orderLabelService
     */
    public function __construct(OrderLabelService $orderLabelService)
    {
        $this->orderLabelService = $orderLabelService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view order', only: ['pdf']),
        ];
    }

    /**
     *
     * Summary: View or download the courier labels of the selected orders as a PDF
     *
     * @param PrintOrderLabelsRequest $request
     * @return Response|JsonResponse
     */
    public function pdf(PrintOrderLabelsRequest $request): Response|JsonResponse
    {
        try {
            Log::info('Order labels request received', [
                'order_ids' => $request->validated('order_ids'),
            ]);

            $labelsPdf = $this->orderLabelService->pdf($request->validated('order_ids'));

            $disposition = $request->boolean('download') ? 'attachment' : 'inline';

            return response($labelsPdf['content'], 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', $disposition . '; filename="' . $labelsPdf['filename'] . '"');

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while generating order labels-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
