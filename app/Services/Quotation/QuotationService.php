<?php

namespace App\Services\Quotation;

use App\Constants\InvoiceConstant;
use App\Constants\OrderConstant;
use App\Constants\QuotationConstant;
use App\Constants\TenantSettingConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\Order;
use App\Models\Quotation;
use App\Repositories\ProductVariant\ProductVariantRepository;
use App\Repositories\Quotation\QuotationRepository;
use App\Repositories\TenantSetting\TenantSettingRepository;
use App\Services\Customer\CustomerService;
use App\Services\Customization\CustomizationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use finfo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class QuotationService
{
    protected QuotationRepository $quotationRepository;
    protected ProductVariantRepository $productVariantRepository;
    protected CustomerService $customerService;
    protected TenantSettingRepository $tenantSettingRepository;
    protected CustomizationService $customizationService;

    /**
     * @param QuotationRepository $quotationRepository
     * @param ProductVariantRepository $productVariantRepository
     * @param CustomerService $customerService
     * @param TenantSettingRepository $tenantSettingRepository
     * @param CustomizationService $customizationService
     */
    public function __construct(
        QuotationRepository      $quotationRepository,
        ProductVariantRepository $productVariantRepository,
        CustomerService          $customerService,
        TenantSettingRepository  $tenantSettingRepository,
        CustomizationService     $customizationService
    )
    {
        $this->quotationRepository = $quotationRepository;
        $this->productVariantRepository = $productVariantRepository;
        $this->customerService = $customerService;
        $this->tenantSettingRepository = $tenantSettingRepository;
        $this->customizationService = $customizationService;
    }

    /**
     *
     * Summary: Retrieve all quotations with pagination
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

            return $this->quotationRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching quotations-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific quotation by ID
     *
     * @param int $quotationId
     * @return Quotation
     * @throws Exception
     */
    public function show(int $quotationId): Quotation
    {
        try {
            $quotation = $this->quotationRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                quotationId: $quotationId
            );

            $quotation->load([
                'customer:id,code,name,phone,phone_other,email,address,city',
                'items.productVariant' => fn($query) => $query->select([
                    'id',
                    'product_id',
                    'image',
                    'selling_price',
                    'wholesale_price',
                    'stock_quantity',
                    'is_active',
                    'deleted_at',
                ]),
                'items.productVariant.product:id,unit,is_manufacturable',
                'items.customizations',
                'order:id,code,status',
                'createdBy:id,name',
                'updatedBy:id,name',
            ]);

            return $quotation;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a quotation-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new quotation
     *
     * @param array $quotationData
     * @return Quotation
     * @throws Throwable
     */
    public function store(array $quotationData): Quotation
    {
        try {
            DB::beginTransaction();

            $tenantId = TenantContextHelper::requireTenantId();

            $quotationItems = $this->buildItems(
                tenantId: $tenantId,
                quotationItems: $quotationData['quotation_items'],
                existingItems: new Collection()
            );

            $quotationData = $this->resolveCustomer($quotationData);
            $quotationData = array_merge($quotationData, $this->calculateTotals(
                quotationData: $quotationData,
                quotationItems: $quotationItems
            ));
            $quotationData['tenant_id'] = $tenantId;
            $quotationData['status'] = QuotationConstant::STATUS_DRAFT;
            $quotationData['valid_until'] = $quotationData['valid_until']
                ?? now(TenantSettingConstant::DEFAULT_TIMEZONE)
                    ->addDays(QuotationConstant::DEFAULT_VALIDITY_DAYS)
                    ->toDateString();
            $quotationData['created_by'] = Auth::id() ?? null;

            $quotation = $this->quotationRepository->store($quotationData);

            $this->customizationService->saveLines(
                savedItems: $this->quotationRepository->syncQuotationItems($quotation, $quotationItems),
                itemsData: $quotationItems
            );

            DB::commit();

            return $quotation;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating a quotation-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the quotation
     *
     * @param int $quotationId
     * @param array $quotationData
     * @return Quotation
     * @throws Throwable
     */
    public function update(int $quotationId, array $quotationData): Quotation
    {
        try {
            DB::beginTransaction();

            $quotation = $this->quotationRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                quotationId: $quotationId
            );

            $this->ensureNotConverted(
                quotation: $quotation,
                action: 'edited'
            );

            $quotationItems = $this->buildItems(
                tenantId: $quotation->tenant_id,
                quotationItems: $quotationData['quotation_items'],
                existingItems: $this->quotationRepository->itemsFor($quotation->id)->keyBy('id')
            );

            $quotationData = $this->resolveCustomer($quotationData);
            $quotationData = array_merge($quotationData, $this->calculateTotals(
                quotationData: $quotationData,
                quotationItems: $quotationItems
            ));
            $quotationData['updated_by'] = Auth::id() ?? null;

            $quotation = $this->quotationRepository->update($quotation, $quotationData);

            $this->customizationService->saveLines(
                savedItems: $this->quotationRepository->syncQuotationItems($quotation, $quotationItems),
                itemsData: $quotationItems
            );

            DB::commit();

            return $quotation;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while updating the quotation-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the quotation
     *
     * @param int $quotationId
     * @return bool
     * @throws Throwable
     */
    public function destroy(int $quotationId): bool
    {
        try {
            DB::beginTransaction();

            $quotation = $this->quotationRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                quotationId: $quotationId
            );

            $this->ensureNotConverted(
                quotation: $quotation,
                action: 'deleted'
            );

            $deleted = $this->quotationRepository->destroy($quotation);

            DB::commit();

            return $deleted;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while deleting the quotation-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Set the quotation's status by hand (draft, sent, accepted or rejected)
     *
     * @param int $quotationId
     * @param array $quotationData
     * @return Quotation
     * @throws Throwable
     */
    public function updateStatus(int $quotationId, array $quotationData): Quotation
    {
        try {
            DB::beginTransaction();

            $quotation = $this->quotationRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                quotationId: $quotationId
            );

            $this->ensureNotConverted(
                quotation: $quotation,
                action: 'changed'
            );

            $quotation = $this->quotationRepository->update($quotation, [
                'status' => $quotationData['status'],
                'updated_by' => Auth::id() ?? null,
            ]);

            DB::commit();

            return $quotation;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while updating the quotation status-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Mark a quotation converted to the given order. Called by OrderService inside the
     * order's transaction, so a failed order leaves the quotation as it was. The quotation row is
     * locked, so it can't be converted twice
     *
     * @param int $quotationId
     * @param Order $order
     * @return Quotation
     * @throws Exception
     */
    public function markConverted(int $quotationId, Order $order): Quotation
    {
        try {
            $quotation = $this->quotationRepository->showForUpdate(
                tenantId: $order->tenant_id,
                quotationId: $quotationId
            );

            if ($quotation->status === QuotationConstant::STATUS_CONVERTED) {
                throw ValidationException::withMessages([
                    'quotation_id' => 'Quotation ' . $quotation->code . ' is already converted to an order.',
                ]);
            }

            if (!in_array($quotation->status, QuotationConstant::CONVERTIBLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'quotation_id' => 'Quotation ' . $quotation->code . ' is '
                        . strtolower($quotation->status_label) . '. Reopen it before converting it.',
                ]);
            }

            return $this->quotationRepository->update($quotation, [
                'status' => QuotationConstant::STATUS_CONVERTED,
                'order_id' => $order->id,
                'converted_at' => now(),
                'updated_by' => Auth::id() ?? null,
            ]);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while converting the quotation-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: When the order made from a quotation is deleted, open the quotation again as accepted
     * so it can be converted once more. Called by OrderService inside the order's transaction
     *
     * @param Order $order
     * @return void
     * @throws Exception
     */
    public function releaseOrder(Order $order): void
    {
        try {
            $quotation = $this->quotationRepository->showByOrder($order->id);

            if (!$quotation) {
                return;
            }

            $this->quotationRepository->update($quotation, [
                'status' => QuotationConstant::STATUS_ACCEPTED,
                'order_id' => null,
                'converted_at' => null,
                'updated_by' => Auth::id() ?? null,
            ]);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while reopening the quotation-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Build the quotation PDF, in the invoice's design, with the tenant's logo, details
     * and invoice settings
     *
     * @param int $quotationId
     * @param bool $combineCustomizations
     * @return array{content: string, filename: string}
     * @throws Exception
     */
    public function pdf(int $quotationId, bool $combineCustomizations = false): array
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();

            $quotation = $this->quotationRepository->show(
                tenantId: $tenantId,
                quotationId: $quotationId
            );

            $quotation->load([
                'tenant',
                'customer:id,name,phone,email,address,city',
                'items.customizations',
            ]);

            $tenantSetting = $this->tenantSettingRepository->show($tenantId);
            $currency = $tenantSetting->currency ?? TenantSettingConstant::DEFAULT_CURRENCY;

            $pdf = Pdf::loadView('pdf.quotation', [
                'combine' => $combineCustomizations,
                'quotation' => $quotation,
                'tenant' => $quotation->tenant,
                'setting' => $tenantSetting,
                'currency' => InvoiceConstant::CURRENCY_SYMBOLS[$currency] ?? $currency,
                'themeColor' => $tenantSetting->invoice_color ?: InvoiceConstant::DEFAULT_COLOR,
                'logo' => $this->logoDataUri($quotation->tenant->logo),
            ]);

            return [
                'content' => $pdf->output(),
                'filename' => $quotation->code . '.pdf',
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while generating a quotation PDF-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Refuse changes to a converted quotation
     *
     * @param Quotation $quotation
     * @param string $action
     * @return void
     * @throws ValidationException
     */
    private function ensureNotConverted(Quotation $quotation, string $action): void
    {
        if ($quotation->status === QuotationConstant::STATUS_CONVERTED) {
            throw ValidationException::withMessages([
                'status' => 'This quotation is converted to an order, so it can no longer be ' . $action . '.',
            ]);
        }
    }

    /**
     *
     * Summary: Create the new customer sent with the quotation, if any, and use its ID
     *
     * @param array $quotationData
     * @return array
     * @throws Throwable
     */
    private function resolveCustomer(array $quotationData): array
    {
        if (empty($quotationData['customer'])) {
            return $quotationData;
        }

        $customer = $this->customerService->store($quotationData['customer']);

        $quotationData['customer_id'] = $customer->id;
        unset($quotationData['customer']);

        return $quotationData;
    }

    /**
     *
     * Summary: Turn the requested items into rows to save, with the product snapshot and line total.
     * A variant that is new to the quotation must be active; items already on it keep their snapshot.
     * Stock is not checked: a quotation holds no stock
     *
     * @param int $tenantId
     * @param array $quotationItems
     * @param Collection $existingItems
     * @return array<int, array>
     * @throws Exception
     */
    private function buildItems(int $tenantId, array $quotationItems, Collection $existingItems): array
    {
        $quotationItems = array_values($quotationItems);

        $productVariants = $this->productVariantRepository->findMany(
            tenantId: $tenantId,
            productVariantIds: array_column($quotationItems, 'product_variant_id')
        )->keyBy('id');

        $rows = [];

        foreach ($quotationItems as $index => $quotationItemData) {
            $existingItem = null;

            if (!empty($quotationItemData['id'])) {
                $existingItem = $existingItems->get((int)$quotationItemData['id']);

                if (!$existingItem) {
                    throw ValidationException::withMessages([
                        'quotation_items.' . $index . '.id' => 'This item does not belong to the quotation.',
                    ]);
                }
            }

            $productVariant = $productVariants->get((int)$quotationItemData['product_variant_id']);
            $keepsVariant = $existingItem && $existingItem->product_variant_id === $productVariant->id;

            if (!$keepsVariant && (
                    $productVariant->trashed()
                    || !$productVariant->is_active
                    || !$productVariant->product
                    || !$productVariant->product->is_active
                )) {
                throw ValidationException::withMessages([
                    'quotation_items.' . $index . '.product_variant_id' => 'This product is not available for sale.',
                ]);
            }

            $unitPrice = round((float)$quotationItemData['unit_price'], 2);
            $quantity = round((float)$quotationItemData['quantity'], 3);
            $discountType = (int)($quotationItemData['discount_type'] ?? OrderConstant::DISCOUNT_TYPE_AMOUNT);
            $discountValue = round((float)($quotationItemData['discount_value'] ?? 0), 2);

            $customizationLines = $this->customizationService->buildLines(
                tenantId: $tenantId,
                customizationLines: $quotationItemData['customizations'] ?? [],
                itemQuantity: $quantity,
                existingLines: $existingItem ? $existingItem->customizations->keyBy('id') : new Collection(),
                field: 'quotation_items.' . $index . '.customizations'
            );

            $grossTotal = round($unitPrice * $quantity + $customizationLines['total'], 2);

            $discount = $this->discountAmount(
                discountType: $discountType,
                discountValue: $discountValue,
                baseAmount: $grossTotal,
                field: 'quotation_items.' . $index . '.discount_value',
                limitMessage: 'The discount can\'t be more than the line total.'
            );

            $rows[] = [
                'id' => $existingItem?->id,
                'product_variant_id' => $productVariant->id,
                'product_name' => $keepsVariant ? $existingItem->product_name : $productVariant->product->name,
                'variant_name' => $keepsVariant ? $existingItem->variant_name : $productVariant->name,
                'sku' => $keepsVariant ? $existingItem->sku : $productVariant->sku,
                'price_type' => $quotationItemData['price_type'],
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'customization_total' => $customizationLines['total'],
                'customizations' => $customizationLines['rows'],
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount' => $discount,
                'line_total' => round($grossTotal - $discount, 2),
                'remarks' => $quotationItemData['remarks'] ?? null,
                'position' => $index,
            ];
        }

        return $rows;
    }

    /**
     *
     * Summary: Quotation totals, worked out on the server from the saved items:
     * total = subtotal - discount + delivery fee
     *
     * @param array $quotationData
     * @param array $quotationItems
     * @return array<string, mixed>
     * @throws ValidationException
     */
    private function calculateTotals(array $quotationData, array $quotationItems): array
    {
        $subtotal = round(array_sum(array_column($quotationItems, 'line_total')), 2);
        $discountType = (int)($quotationData['discount_type'] ?? OrderConstant::DISCOUNT_TYPE_AMOUNT);
        $discountValue = round((float)($quotationData['discount_value'] ?? 0), 2);
        $deliveryFee = round((float)($quotationData['delivery_fee'] ?? 0), 2);

        $discount = $this->discountAmount(
            discountType: $discountType,
            discountValue: $discountValue,
            baseAmount: $subtotal,
            field: 'discount_value',
            limitMessage: 'The discount can\'t be more than the items total.'
        );

        return [
            'subtotal' => $subtotal,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'discount' => $discount,
            'delivery_fee' => $deliveryFee,
            'total' => round($subtotal - $discount + $deliveryFee, 2),
        ];
    }

    /**
     *
     * Summary: The amount a discount comes to: a fixed amount, or a percentage of the base amount.
     * A percentage can't pass 100 and an amount can't pass the base amount
     *
     * @param int $discountType
     * @param float $discountValue
     * @param float $baseAmount
     * @param string $field
     * @param string $limitMessage
     * @return float
     * @throws ValidationException
     */
    private function discountAmount(
        int    $discountType,
        float  $discountValue,
        float  $baseAmount,
        string $field,
        string $limitMessage
    ): float
    {
        if ($discountType === OrderConstant::DISCOUNT_TYPE_PERCENTAGE) {
            if ($discountValue > 100) {
                throw ValidationException::withMessages([
                    $field => 'The discount can\'t be more than 100%.',
                ]);
            }

            return round($baseAmount * $discountValue / 100, 2);
        }

        if ($discountValue > $baseAmount) {
            throw ValidationException::withMessages([
                $field => $limitMessage,
            ]);
        }

        return $discountValue;
    }

    /**
     *
     * Summary: The tenant's logo as a data URI, so the PDF renderer needs no file access. Null when
     * there is no logo
     *
     * @param string|null $path
     * @return string|null
     */
    private function logoDataUri(string|null $path): string|null
    {
        if (!$path || !Storage::disk('public')->exists($path)) {
            return null;
        }

        $contents = Storage::disk('public')->get($path);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($contents) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode($contents);
    }
}
