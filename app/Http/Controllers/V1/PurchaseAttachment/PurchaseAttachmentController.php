<?php

namespace App\Http\Controllers\V1\PurchaseAttachment;

use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseAttachment\StorePurchaseAttachmentRequest;
use App\Services\PurchaseAttachment\PurchaseAttachmentService;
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

class PurchaseAttachmentController extends Controller implements HasMiddleware
{
    protected PurchaseAttachmentService $purchaseAttachmentService;

    /**
     * @param PurchaseAttachmentService $purchaseAttachmentService
     */
    public function __construct(PurchaseAttachmentService $purchaseAttachmentService)
    {
        $this->purchaseAttachmentService = $purchaseAttachmentService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view purchase', only: ['show']),
            new Middleware('permission:create purchase|edit purchase', only: ['store']),
            new Middleware('permission:edit purchase', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve a specific purchase attachment by ID
     *
     * @param Request $request
     * @param int $purchaseId
     * @param int $purchaseAttachmentId
     * @return BinaryFileResponse|JsonResponse
     */
    public function show(Request $request, int $purchaseId, int $purchaseAttachmentId): BinaryFileResponse|JsonResponse
    {
        try {
            $file = $this->purchaseAttachmentService->file($purchaseId, $purchaseAttachmentId);

            $disposition = HeaderUtils::makeDisposition(
                $request->boolean('download') ? HeaderUtils::DISPOSITION_ATTACHMENT : HeaderUtils::DISPOSITION_INLINE,
                $file['name'],
                Str::ascii($file['name']) ?: 'attachment'
            );

            return response()->file($file['path'], [
                'Content-Type' => $file['mime_type'],
                'Content-Disposition' => $disposition,
            ]);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a purchase attachment-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }


    /**
     *
     * Summary: Store a new purchase attachment
     *
     * @param StorePurchaseAttachmentRequest $request
     * @param int $purchaseId
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StorePurchaseAttachmentRequest $request, int $purchaseId): JsonResponse
    {
        try {
            Log::info('Store request received for purchase attachment', [
                'purchase_id' => $purchaseId,
                'file_count' => count($request->file('files', [])),
            ]);

            $purchaseAttachments = $this->purchaseAttachmentService->store($purchaseId, $request->file('files'));

            return $this->successResponse(
                data: $purchaseAttachments,
                message: 'Files uploaded successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while uploading purchase attachments-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the purchase attachment
     *
     * @param int $purchaseId
     * @param int $purchaseAttachmentId
     * @return JsonResponse
     * @throws Throwable
     */
    public function destroy(int $purchaseId, int $purchaseAttachmentId): JsonResponse
    {
        try {
            Log::info('Purchase attachment delete request received: ' . $purchaseAttachmentId, [
                'purchase_id' => $purchaseId,
            ]);

            $this->purchaseAttachmentService->destroy($purchaseId, $purchaseAttachmentId);

            return $this->successResponse(
                message: 'File deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the purchase attachment-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
