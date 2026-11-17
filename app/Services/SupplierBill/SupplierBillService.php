<?php

namespace App\Services\SupplierBill;

use App\Constants\InvoiceConstant;
use App\Constants\OrderConstant;
use App\Constants\SupplierBillConstant;
use App\Constants\SupplierConstant;
use App\Constants\TenantSettingConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\SupplierBill;
use App\Repositories\Supplier\SupplierRepository;
use App\Repositories\SupplierBill\SupplierBillRepository;
use App\Repositories\TenantSetting\TenantSettingRepository;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use finfo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class SupplierBillService
{
    protected SupplierBillRepository $supplierBillRepository;
    protected SupplierRepository $supplierRepository;
    protected TenantSettingRepository $tenantSettingRepository;

    /**
     * @param SupplierBillRepository $supplierBillRepository
     * @param SupplierRepository $supplierRepository
     * @param TenantSettingRepository $tenantSettingRepository
     */
    public function __construct(
        SupplierBillRepository  $supplierBillRepository,
        SupplierRepository      $supplierRepository,
        TenantSettingRepository $tenantSettingRepository
    )
    {
        $this->supplierBillRepository = $supplierBillRepository;
        $this->supplierRepository = $supplierRepository;
        $this->tenantSettingRepository = $tenantSettingRepository;
    }

    /**
     *
     * Summary: Retrieve all supplier bills with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $search = $search ?? [];
            $search['tenant_id'] = TenantContextHelper::requireTenantId();

            return $this->supplierBillRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching supplier bills-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific supplier bill of a tenant by ID
     *
     * @param int $supplierBillId
     * @return SupplierBill
     * @throws Exception
     */
    public function show(int $supplierBillId): SupplierBill
    {
        try {
            $supplierBill = $this->supplierBillRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                supplierBillId: $supplierBillId
            );

            return $this->loadDetails($supplierBill);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a supplier bill-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new supplier bill
     *
     * @param array $supplierBillData
     * @return SupplierBill
     * @throws Throwable
     */
    public function store(array $supplierBillData): SupplierBill
    {
        try {
            DB::beginTransaction();

            $tenantId = TenantContextHelper::requireTenantId();
            $supplierId = (int)$supplierBillData['supplier_id'];

            $this->ensureManufacturer(
                tenantId: $tenantId,
                supplierId: $supplierId,
                forNewBill: true
            );

            $stepIds = array_values(array_unique(array_map('intval', $supplierBillData['production_order_cost_ids'])));

            $steps = $this->supplierBillRepository->unbilledSteps(
                tenantId: $tenantId,
                supplierId: $supplierId,
                productionOrderCostIds: $stepIds
            );

            if ($steps->count() !== count($stepIds)) {
                throw ValidationException::withMessages([
                    'production_order_cost_ids' => 'Some of the steps are already billed, not done, or not this '
                        . 'supplier\'s. Reload the list and choose again.',
                ]);
            }

            $total = round($steps->sum(fn($step) => (float)$step->owed_amount), 2);

            if ($total <= 0) {
                throw ValidationException::withMessages([
                    'production_order_cost_ids' => 'The chosen steps owe nothing to bill.',
                ]);
            }

            $supplierBill = $this->supplierBillRepository->store([
                'tenant_id' => $tenantId,
                'supplier_id' => $supplierId,
                'bill_date' => $supplierBillData['bill_date'],
                'status' => SupplierBillConstant::STATUS_ACTIVE,
                'total' => $total,
                'payment_status' => OrderConstant::PAYMENT_STATUS_UNPAID,
                'remarks' => $supplierBillData['remarks'] ?? null,
                'created_by' => Auth::id() ?? null,
            ]);

            $this->supplierBillRepository->setStepsBill($stepIds, $supplierBill->id);

            DB::commit();

            return $supplierBill;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating a supplier bill-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the supplier bill
     *
     * @param int $supplierBillId
     * @param array $supplierBillData
     * @return SupplierBill
     * @throws Exception
     */
    public function update(int $supplierBillId, array $supplierBillData): SupplierBill
    {
        try {
            $supplierBill = $this->supplierBillRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                supplierBillId: $supplierBillId
            );

            if ($supplierBill->status !== SupplierBillConstant::STATUS_ACTIVE) {
                throw ValidationException::withMessages([
                    'status' => 'A cancelled bill can\'t be changed.',
                ]);
            }

            return $this->supplierBillRepository->update($supplierBill, [
                'bill_date' => $supplierBillData['bill_date'],
                'remarks' => $supplierBillData['remarks'] ?? null,
                'updated_by' => Auth::id() ?? null,
            ]);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the supplier bill-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete a cancelled supplier bill
     *
     * @param int $supplierBillId
     * @return bool
     * @throws Exception
     */
    public function destroy(int $supplierBillId): bool
    {
        try {
            $supplierBill = $this->supplierBillRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                supplierBillId: $supplierBillId
            );

            if ($supplierBill->status !== SupplierBillConstant::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'status' => 'Cancel the bill before deleting it.',
                ]);
            }

            return $this->supplierBillRepository->destroy($supplierBill);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the supplier bill-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Cancel a bill that has no payments. Its steps come off it, so they can be billed again
     *
     * @param int $supplierBillId
     * @return SupplierBill
     * @throws Throwable
     */
    public function cancel(int $supplierBillId): SupplierBill
    {
        try {
            DB::beginTransaction();

            $supplierBill = $this->supplierBillRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                supplierBillId: $supplierBillId
            );

            if ($supplierBill->status !== SupplierBillConstant::STATUS_ACTIVE) {
                throw ValidationException::withMessages([
                    'status' => 'This bill is already cancelled.',
                ]);
            }

            if ((float)$supplierBill->paid_amount > 0) {
                throw ValidationException::withMessages([
                    'status' => 'Rs. ' . number_format((float)$supplierBill->paid_amount, 2) . ' has been paid on this '
                        . 'bill. Delete the payments first.',
                ]);
            }

            $this->supplierBillRepository->setStepsBill(
                productionOrderCostIds: $this->supplierBillRepository->stepIdsFor($supplierBill->id),
                supplierBillId: null
            );

            $supplierBill = $this->supplierBillRepository->update($supplierBill, [
                'status' => SupplierBillConstant::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'updated_by' => Auth::id() ?? null,
            ]);

            DB::commit();

            return $supplierBill;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while cancelling the supplier bill-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The bill as a PDF, laid out like the tenant's invoices: the business at the top, the
     * supplier, each step with its production order, and what has been paid
     *
     * @param int $supplierBillId
     * @return array{content: string, filename: string}
     * @throws Exception
     */
    public function pdf(int $supplierBillId): array
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();

            $supplierBill = $this->loadDetails($this->supplierBillRepository->show(
                tenantId: $tenantId,
                supplierBillId: $supplierBillId
            ));
            $supplierBill->load('tenant');

            $tenantSetting = $this->tenantSettingRepository->show($tenantId);
            $currency = $tenantSetting->currency ?? TenantSettingConstant::DEFAULT_CURRENCY;

            $pdf = Pdf::loadView('pdf.supplier-bill', [
                'bill' => $supplierBill,
                'tenant' => $supplierBill->tenant,
                'currency' => InvoiceConstant::CURRENCY_SYMBOLS[$currency] ?? $currency,
                'themeColor' => $tenantSetting->invoice_color ?: InvoiceConstant::DEFAULT_COLOR,
                'logo' => $this->imageDataUri($supplierBill->tenant->logo),
            ]);

            return [
                'content' => $pdf->output(),
                'filename' => $supplierBill->code . '.pdf',
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while generating a supplier bill PDF-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Load what the bill shows: its supplier, its steps with their production orders, and
     * its payments
     *
     * @param SupplierBill $supplierBill
     * @return SupplierBill
     */
    private function loadDetails(SupplierBill $supplierBill): SupplierBill
    {
        return $supplierBill->load([
            'supplier:id,code,name,contact_person,phone,phone_other,email,address,city,deleted_at',
            'lines.costType:id,name',
            'lines.productionOrder:id,code,product_variant_id,quantity,status,deleted_at',
            'lines.productionOrder.productVariant:id,product_id,sku,name,deleted_at',
            'lines.productionOrder.productVariant.product:id,name,unit,deleted_at',
            'payments.createdBy:id,name',
            'createdBy:id,name',
            'updatedBy:id,name',
        ]);
    }

    /**
     *
     * Summary: The supplier must be one of the tenant's manufacturing suppliers (and, for a new bill,
     * not deleted)
     *
     * @param int $tenantId
     * @param int $supplierId
     * @param bool $forNewBill
     * @return void
     * @throws Exception
     */
    private function ensureManufacturer(int $tenantId, int $supplierId, bool $forNewBill): void
    {
        try {
            $supplier = $this->supplierRepository->show(
                tenantId: $tenantId,
                supplierId: $supplierId
            );

        } catch (ModelNotFoundException) {
            throw ValidationException::withMessages([
                'supplier_id' => 'Select a supplier.',
            ]);
        }

        if ($supplier->type !== SupplierConstant::TYPE_MANUFACTURING) {
            throw ValidationException::withMessages([
                'supplier_id' => $supplier->name . ' is not a manufacturing supplier.',
            ]);
        }

        if ($forNewBill && $supplier->trashed()) {
            throw ValidationException::withMessages([
                'supplier_id' => $supplier->name . ' has been deleted.',
            ]);
        }
    }

    /**
     *
     * Summary: The tenant's logo as a data URI for the PDF, or null
     *
     * @param string|null $path
     * @return string|null
     */
    private function imageDataUri(string|null $path): string|null
    {
        if (!$path || !Storage::disk('public')->exists($path)) {
            return null;
        }

        $contents = Storage::disk('public')->get($path);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($contents) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode($contents);
    }

    /**
     *
     * Summary: A supplier's production steps that are done and not billed yet, across its
     * production orders, to choose from for a new bill
     *
     * @param int $supplierId
     * @return Collection
     * @throws Exception
     */
    public function unbilledSteps(int $supplierId): Collection
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();

            $this->ensureManufacturer(
                tenantId: $tenantId,
                supplierId: $supplierId,
                forNewBill: false
            );

            return $this->supplierBillRepository->unbilledSteps(
                tenantId: $tenantId,
                supplierId: $supplierId
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching unbilled production steps-(service): '
            );

            throw $exception;
        }
    }
}
