<?php

namespace App\Services\OrderAttachment;

use App\Constants\OrderAttachmentConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\OrderAttachment;
use App\Repositories\Order\OrderRepository;
use App\Repositories\OrderAttachment\OrderAttachmentRepository;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderAttachmentService
{
    protected OrderAttachmentRepository $orderAttachmentRepository;
    protected OrderRepository $orderRepository;

    /**
     * @param OrderAttachmentRepository $orderAttachmentRepository
     * @param OrderRepository $orderRepository
     */
    public function __construct(
        OrderAttachmentRepository $orderAttachmentRepository,
        OrderRepository           $orderRepository
    )
    {
        $this->orderAttachmentRepository = $orderAttachmentRepository;
        $this->orderRepository = $orderRepository;
    }

    /**
     *
     * Summary: Upload artworks to an order
     *
     * @param int $orderId
     * @param UploadedFile[] $files
     * @return array<int, OrderAttachment>
     * @throws Throwable
     */
    public function store(int $orderId, array $files): array
    {
        $storedPaths = [];

        try {
            DB::beginTransaction();

            $order = $this->orderRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                orderId: $orderId
            );

            $existingCount = $this->orderAttachmentRepository->countFor($order->id);

            if ($existingCount + count($files) > OrderAttachmentConstant::MAX_PER_ORDER) {
                throw ValidationException::withMessages([
                    'files' => 'An order can have up to ' . OrderAttachmentConstant::MAX_PER_ORDER
                        . ' files. It already has ' . $existingCount . '.',
                ]);
            }

            $orderAttachments = [];

            foreach ($files as $file) {
                $path = $file->store(
                    OrderAttachmentConstant::DIRECTORY . '/' . $order->tenant_id,
                    OrderAttachmentConstant::DISK
                );
                $storedPaths[] = $path;

                $orderAttachments[] = $this->orderAttachmentRepository->store([
                    'tenant_id' => $order->tenant_id,
                    'order_id' => $order->id,
                    'file_path' => $path,
                    'original_name' => mb_strimwidth($file->getClientOriginalName(), 0, 255),
                    'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                    'size' => $file->getSize(),
                    'created_by' => Auth::id() ?? null,
                ]);
            }

            DB::commit();

            return $orderAttachments;

        } catch (Exception $exception) {
            Storage::disk(OrderAttachmentConstant::DISK)->delete($storedPaths);

            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while uploading order attachments-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the order attachment
     *
     * @param int $orderId
     * @param int $orderAttachmentId
     * @return bool
     * @throws Throwable
     */
    public function destroy(int $orderId, int $orderAttachmentId): bool
    {
        try {
            DB::beginTransaction();

            $tenantId = TenantContextHelper::requireTenantId();

            $order = $this->orderRepository->showForUpdate(
                tenantId: $tenantId,
                orderId: $orderId
            );

            $orderAttachment = $this->orderAttachmentRepository->show(
                tenantId: $tenantId,
                orderId: $order->id,
                orderAttachmentId: $orderAttachmentId
            );

            $filePath = $orderAttachment->file_path;

            $deleted = $this->orderAttachmentRepository->destroy($orderAttachment);

            DB::commit();

            Storage::disk(OrderAttachmentConstant::DISK)->delete($filePath);

            return $deleted;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while deleting the order attachment-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The stored file of an order attachment, for streaming it back to the user
     *
     * @param int $orderId
     * @param int $orderAttachmentId
     * @return array{path: string, name: string, mime_type: string, viewable: bool}
     * @throws Exception
     */
    public function file(int $orderId, int $orderAttachmentId): array
    {
        try {
            $orderAttachment = $this->orderAttachmentRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                orderId: $orderId,
                orderAttachmentId: $orderAttachmentId
            );

            $disk = Storage::disk(OrderAttachmentConstant::DISK);

            if (!$disk->exists($orderAttachment->file_path)) {
                throw new ModelNotFoundException('The file is missing from storage.');
            }

            return [
                'path' => $disk->path($orderAttachment->file_path),
                'name' => $orderAttachment->original_name,
                'mime_type' => $orderAttachment->mime_type,
                'viewable' => $orderAttachment->is_viewable,
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an order attachment-(service): '
            );

            throw $exception;
        }
    }
}
