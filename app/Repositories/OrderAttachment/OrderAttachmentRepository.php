<?php

namespace App\Repositories\OrderAttachment;

use App\Helpers\ApiExceptionHelper;
use App\Models\OrderAttachment;
use Exception;

class OrderAttachmentRepository
{
    /**
     *
     * Summary: Retrieve a specific file of a tenant's order
     *
     * @param int $tenantId
     * @param int $orderId
     * @param int $orderAttachmentId
     * @return OrderAttachment
     * @throws Exception
     */
    public function show(int $tenantId, int $orderId, int $orderAttachmentId): OrderAttachment
    {
        try {
            return OrderAttachment::where('tenant_id', '=', $tenantId)
                ->where('order_id', '=', $orderId)
                ->findOrFail($orderAttachmentId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an order attachment-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new order attachment
     *
     * @param array $orderAttachmentData
     * @return OrderAttachment
     * @throws Exception
     */
    public function store(array $orderAttachmentData): OrderAttachment
    {
        try {
            $orderAttachment = new OrderAttachment();
            $orderAttachment->tenant_id = $orderAttachmentData['tenant_id'];
            $orderAttachment->order_id = $orderAttachmentData['order_id'];
            $orderAttachment->file_path = $orderAttachmentData['file_path'];
            $orderAttachment->original_name = $orderAttachmentData['original_name'];
            $orderAttachment->mime_type = $orderAttachmentData['mime_type'];
            $orderAttachment->size = $orderAttachmentData['size'];
            $orderAttachment->created_by = $orderAttachmentData['created_by'];
            $orderAttachment->save();

            return $orderAttachment;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating an order attachment-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the order attachment row
     *
     * @param OrderAttachment $orderAttachment
     * @return bool
     * @throws Exception
     */
    public function destroy(OrderAttachment $orderAttachment): bool
    {
        try {
            return (bool)$orderAttachment->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the order attachment-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The number of files on an order
     *
     * @param int $orderId
     * @return int
     * @throws Exception
     */
    public function countFor(int $orderId): int
    {
        try {
            return OrderAttachment::where('order_id', '=', $orderId)->count();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting order attachments-(repository): '
            );

            throw $exception;
        }
    }
}
