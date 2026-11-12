<?php

namespace App\Repositories\PurchaseAttachment;

use App\Helpers\ApiExceptionHelper;
use App\Models\PurchaseAttachment;
use Exception;

class PurchaseAttachmentRepository
{
    /**
     *
     * Summary: Retrieve a specific file of a tenant's purchase
     *
     * @param int $tenantId
     * @param int $purchaseId
     * @param int $purchaseAttachmentId
     * @return PurchaseAttachment
     * @throws Exception
     */
    public function show(int $tenantId, int $purchaseId, int $purchaseAttachmentId): PurchaseAttachment
    {
        try {
            return PurchaseAttachment::where('tenant_id', '=', $tenantId)
                ->where('purchase_id', '=', $purchaseId)
                ->findOrFail($purchaseAttachmentId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a purchase attachment-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new purchase attachment
     *
     * @param array $purchaseAttachmentData
     * @return PurchaseAttachment
     * @throws Exception
     */
    public function store(array $purchaseAttachmentData): PurchaseAttachment
    {
        try {
            $purchaseAttachment = new PurchaseAttachment();
            $purchaseAttachment->tenant_id = $purchaseAttachmentData['tenant_id'];
            $purchaseAttachment->purchase_id = $purchaseAttachmentData['purchase_id'];
            $purchaseAttachment->file_path = $purchaseAttachmentData['file_path'];
            $purchaseAttachment->original_name = $purchaseAttachmentData['original_name'];
            $purchaseAttachment->mime_type = $purchaseAttachmentData['mime_type'];
            $purchaseAttachment->size = $purchaseAttachmentData['size'];
            $purchaseAttachment->created_by = $purchaseAttachmentData['created_by'];
            $purchaseAttachment->save();

            return $purchaseAttachment;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a purchase attachment-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the purchase attachment row (the file is removed by the service)
     *
     * @param PurchaseAttachment $purchaseAttachment
     * @return bool
     * @throws Exception
     */
    public function destroy(PurchaseAttachment $purchaseAttachment): bool
    {
        try {
            return (bool)$purchaseAttachment->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the purchase attachment-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The number of files on a purchase
     *
     * @param int $purchaseId
     * @return int
     * @throws Exception
     */
    public function countFor(int $purchaseId): int
    {
        try {
            return PurchaseAttachment::where('purchase_id', '=', $purchaseId)->count();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting purchase attachments-(repository): '
            );

            throw $exception;
        }
    }
}
