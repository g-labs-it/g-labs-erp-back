<?php

namespace App\Services\Customization;

use App\Constants\CustomizationConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\Customization;
use App\Models\OrderItem;
use App\Models\QuotationItem;
use App\Repositories\Customization\CustomizationRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CustomizationService
{
    protected CustomizationRepository $customizationRepository;

    /**
     * @param CustomizationRepository $customizationRepository
     */
    public function __construct(CustomizationRepository $customizationRepository)
    {
        $this->customizationRepository = $customizationRepository;
    }

    /**
     *
     * Summary: Retrieve all customizations with pagination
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

            return $this->customizationRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching customizations-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific customization by ID
     *
     * @param int $customizationId
     * @return Customization
     * @throws Exception
     */
    public function show(int $customizationId): Customization
    {
        try {
            $customization = $this->customizationRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                customizationId: $customizationId
            );

            $customization->load([
                'createdBy:id,name',
                'updatedBy:id,name',
            ]);

            return $customization;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a customization-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new customization
     *
     * @param array $customizationData
     * @return Customization
     * @throws Exception
     */
    public function store(array $customizationData): Customization
    {
        try {
            $customizationData['tenant_id'] = TenantContextHelper::requireTenantId();
            $customizationData['name'] = trim($customizationData['name']);
            $customizationData['is_active'] = $customizationData['is_active'] ?? CustomizationConstant::ACTIVE;
            $customizationData['created_by'] = Auth::id() ?? null;

            return $this->customizationRepository->store($customizationData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a customization-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the customization
     *
     * @param int $customizationId
     * @param array $customizationData
     * @return Customization
     * @throws Exception
     */
    public function update(int $customizationId, array $customizationData): Customization
    {
        try {
            $customization = $this->customizationRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                customizationId: $customizationId
            );

            $customizationData['name'] = trim($customizationData['name']);
            $customizationData['is_active'] = $customizationData['is_active'] ?? CustomizationConstant::ACTIVE;
            $customizationData['updated_by'] = Auth::id() ?? null;

            return $this->customizationRepository->update($customization, $customizationData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the customization-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the customization
     *
     * @param int $customizationId
     * @return bool
     * @throws Exception
     */
    public function destroy(int $customizationId): bool
    {
        try {
            $customization = $this->customizationRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                customizationId: $customizationId
            );

            return $this->customizationRepository->destroy($customization);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the customization-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Turn the customizations sent for one quotation or order line into rows to save. A
     * per-unit charge takes the line's quantity and a one-time charge 1. A customization that is new
     * to the line must be active; a line already saved (sent with its id) keeps its name, charge type
     * and cost. Errors are reported on <field>.<index>.<key>
     *
     * @param int $tenantId
     * @param array $customizationLines
     * @param float $itemQuantity
     * @param Collection $existingLines the line's saved customizations, keyed by id
     * @param string $field
     * @return array{rows: array<int, array>, total: float}
     * @throws Exception
     */
    public function buildLines(
        int        $tenantId,
        array      $customizationLines,
        float      $itemQuantity,
        Collection $existingLines,
        string     $field
    ): array
    {
        $customizationLines = array_values($customizationLines);

        $customizations = $this->customizationRepository->findMany(
            tenantId: $tenantId,
            customizationIds: array_column($customizationLines, 'customization_id')
        )->keyBy('id');

        $rows = [];

        foreach ($customizationLines as $index => $customizationLineData) {
            $existingLine = null;

            if (!empty($customizationLineData['id'])) {
                $existingLine = $existingLines->get((int)$customizationLineData['id']);

                if (!$existingLine) {
                    throw ValidationException::withMessages([
                        $field . '.' . $index . '.id' => 'This customization does not belong to the line.',
                    ]);
                }
            }

            $customization = $customizations->get((int)$customizationLineData['customization_id']);
            $keepsLine = $existingLine && $customization && $existingLine->customization_id === $customization->id;

            if (!$customization) {
                throw ValidationException::withMessages([
                    $field . '.' . $index . '.customization_id' => 'Select a customization.',
                ]);
            }

            if (!$keepsLine && ($customization->trashed() || !$customization->is_active)) {
                throw ValidationException::withMessages([
                    $field . '.' . $index . '.customization_id' => $customization->name . ' is no longer offered.',
                ]);
            }

            $chargeType = $keepsLine ? $existingLine->charge_type : $customization->charge_type;
            $quantity = $chargeType === CustomizationConstant::CHARGE_PER_UNIT ? $itemQuantity : 1.0;
            $unitPrice = round((float)$customizationLineData['unit_price'], 2);
            $details = trim((string)($customizationLineData['details'] ?? ''));

            $rows[] = [
                'customization_id' => $customization->id,
                'name' => $keepsLine ? $existingLine->name : $customization->name,
                'charge_type' => $chargeType,
                'details' => $details === '' ? null : $details,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'unit_cost' => $keepsLine ? $existingLine->unit_cost : $customization->cost,
                'amount' => round($unitPrice * $quantity, 2),
                'position' => $index,
            ];
        }

        return [
            'rows' => $rows,
            'total' => round(array_sum(array_column($rows, 'amount')), 2),
        ];
    }

    /**
     *
     * Summary: Save the customizations of each saved quotation or order line. A line's
     * customizations are saved again in full each time, from the rows buildLines made
     *
     * @param array<int, OrderItem|QuotationItem> $savedItems the saved lines, keyed as $itemsData
     * @param array $itemsData the lines' data, each with its 'customizations' rows
     * @return void
     * @throws Exception
     */
    public function saveLines(array $savedItems, array $itemsData): void
    {
        try {
            foreach ($savedItems as $key => $item) {
                $this->customizationRepository->replaceLines(
                    item: $item,
                    customizationRows: $itemsData[$key]['customizations'] ?? []
                );
            }

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while saving line customizations-(service): '
            );

            throw $exception;
        }
    }
}
