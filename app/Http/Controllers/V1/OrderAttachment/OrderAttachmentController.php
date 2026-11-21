<?php

namespace App\Http\Controllers\V1\OrderAttachment;

use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\OrderAttachment\StoreOrderAttachmentRequest;
use App\Services\OrderAttachment\OrderAttachmentService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Throwable;

class OrderAttachmentController extends Controller implements HasMiddleware
{
    protected OrderAttachmentService $orderAttachmentService;

    /**
     * @param OrderAttachmentService $orderAttachmentService
     */
    public function __construct(OrderAttachmentService $orderAttachmentService)
    {
        $this->orderAttachmentService = $orderAttachmentService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view order', only: ['show']),
            new Middleware('permission:create order|edit order', only: ['store']),
            new Middleware('permission:edit order', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: View or download an order attachment
     *
     * @param Request $request
     * @param int $orderId
     * @param int $orderAttachmentId
     * @return BinaryFileResponse|JsonResponse
     */
    public function show(Request $request, int $orderId, int $orderAttachmentId): BinaryFileResponse|JsonResponse
    {
        try {
            $file = $this->orderAttachmentService->file($orderId, $orderAttachmentId);

            $inline = $file['viewable'] && !$request->boolean('download');

            $disposition = HeaderUtils::makeDisposition(
                $inline ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT,
                $file['name'],
                Str::ascii($file['name']) ?: 'attachment'
            );

            return response()->file($file['path'], [
                'Content-Type' => $file['viewable'] ? $file['mime_type'] : 'application/octet-stream',
                'Content-Disposition' => $disposition,
                'X-Content-Type-Options' => 'nosniff',
            ]);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an order attachment-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Upload artworks to an order
     *
     * @param StoreOrderAttachmentRequest $request
     * @param int $orderId
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreOrderAttachmentRequest $request, int $orderId): JsonResponse
    {
        try {
            Log::info('Store request received for order attachment', [
                'order_id' => $orderId,
                'file_count' => count($request->file('files', [])),
            ]);

            $orderAttachments = $this->orderAttachmentService->store($orderId, $request->file('files'));

            return $this->successResponse(
                data: $orderAttachments,
                message: 'Files uploaded successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while uploading order attachments-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the order attachment
     *
     * @param int $orderId
     * @param int $orderAttachmentId
     * @return JsonResponse
     * @throws Throwable
     */
    public function destroy(int $orderId, int $orderAttachmentId): JsonResponse
    {
        try {
            Log::info('Order attachment delete request received: ' . $orderAttachmentId, [
                'order_id' => $orderId,
            ]);

            $this->orderAttachmentService->destroy($orderId, $orderAttachmentId);

            return $this->successResponse(
                message: 'File deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the order attachment-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
