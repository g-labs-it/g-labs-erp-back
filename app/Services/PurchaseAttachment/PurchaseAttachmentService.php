<?php

namespace App\Services\PurchaseAttachment;

use App\Constants\PurchaseAttachmentConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\PurchaseAttachment;
use App\Repositories\Purchase\PurchaseRepository;
use App\Repositories\PurchaseAttachment\PurchaseAttachmentRepository;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class PurchaseAttachmentService
{
    protected PurchaseAttachmentRepository $purchaseAttachmentRepository;
    protected PurchaseRepository $purchaseRepository;

    /**
     * @param PurchaseAttachmentRepository $purchaseAttachmentRepository
     * @param PurchaseRepository $purchaseRepository
     */
    public function __construct(
        PurchaseAttachmentRepository $purchaseAttachmentRepository,
        PurchaseRepository           $purchaseRepository
    )
    {
        $this->purchaseAttachmentRepository = $purchaseAttachmentRepository;
        $this->purchaseRepository = $purchaseRepository;
    }

    /**
     *
     * Summary: Store a new purchase attachment
     *
     * @param int $purchaseId
     * @param UploadedFile[] $files
     * @return array<int, PurchaseAttachment>
     * @throws Throwable
     */
    public function store(int $purchaseId, array $files): array
    {
        $storedPaths = [];

        try {
            DB::beginTransaction();

            $purchase = $this->purchaseRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                purchaseId: $purchaseId
            );

            $existingCount = $this->purchaseAttachmentRepository->countFor($purchase->id);

            if ($existingCount + count($files) > PurchaseAttachmentConstant::MAX_PER_PURCHASE) {
                throw ValidationException::withMessages([
                    'files' => 'A purchase can have up to ' . PurchaseAttachmentConstant::MAX_PER_PURCHASE
                        . ' files. It already has ' . $existingCount . '.',
                ]);
            }

            $purchaseAttachments = [];

            foreach ($files as $file) {
                $path = $file->store(
                    PurchaseAttachmentConstant::DIRECTORY . '/' . $purchase->tenant_id,
                    PurchaseAttachmentConstant::DISK
                );
                $storedPaths[] = $path;

                $purchaseAttachments[] = $this->purchaseAttachmentRepository->store([
                    'tenant_id' => $purchase->tenant_id,
                    'purchase_id' => $purchase->id,
                    'file_path' => $path,
                    'original_name' => mb_strimwidth($file->getClientOriginalName(), 0, 255),
                    'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                    'size' => $file->getSize(),
                    'created_by' => Auth::id() ?? null,
                ]);
            }

            DB::commit();

            return $purchaseAttachments;

        } catch (Exception $exception) {
            Storage::disk(PurchaseAttachmentConstant::DISK)->delete($storedPaths);

            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while uploading purchase attachments-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the purchase attachment
     *
     * @param int $purchaseId
     * @param int $purchaseAttachmentId
     * @return bool
     * @throws Throwable
     */
    public function destroy(int $purchaseId, int $purchaseAttachmentId): bool
    {
        try {
            DB::beginTransaction();

            $tenantId = TenantContextHelper::requireTenantId();

            $purchase = $this->purchaseRepository->showForUpdate(
                tenantId: $tenantId,
                purchaseId: $purchaseId
            );

            $purchaseAttachment = $this->purchaseAttachmentRepository->show(
                tenantId: $tenantId,
                purchaseId: $purchase->id,
                purchaseAttachmentId: $purchaseAttachmentId
            );

            $filePath = $purchaseAttachment->file_path;

            $deleted = $this->purchaseAttachmentRepository->destroy($purchaseAttachment);

            DB::commit();

            Storage::disk(PurchaseAttachmentConstant::DISK)->delete($filePath);

            return $deleted;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while deleting the purchase attachment-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The stored file of a purchase attachment, for streaming it back to the user
     *
     * @param int $purchaseId
     * @param int $purchaseAttachmentId
     * @return array{path: string, name: string, mime_type: string}
     * @throws Exception
     */
    public function file(int $purchaseId, int $purchaseAttachmentId): array
    {
        try {
            $purchaseAttachment = $this->purchaseAttachmentRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                purchaseId: $purchaseId,
                purchaseAttachmentId: $purchaseAttachmentId
            );

            $disk = Storage::disk(PurchaseAttachmentConstant::DISK);

            if (!$disk->exists($purchaseAttachment->file_path)) {
                throw new ModelNotFoundException('The file is missing from storage.');
            }

            return [
                'path' => $disk->path($purchaseAttachment->file_path),
                'name' => $purchaseAttachment->original_name,
                'mime_type' => $purchaseAttachment->mime_type,
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a purchase attachment-(service): '
            );

            throw $exception;
        }
    }
}
