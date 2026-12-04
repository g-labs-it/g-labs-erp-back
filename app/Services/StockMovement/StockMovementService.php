<?php

namespace App\Services\StockMovement;

use App\Constants\ProductBatchConstant;
use App\Constants\ProductionOrderConstant;
use App\Constants\StockMovementConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\Order;
use App\Models\ProductBatch;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Repositories\ProductBatch\ProductBatchRepository;
use App\Repositories\ProductVariant\ProductVariantRepository;
use App\Repositories\StockMovement\StockMovementRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class StockMovementService
{
    private const float QUANTITY_EPSILON = 0.0005;

    protected StockMovementRepository $stockMovementRepository;
    protected ProductVariantRepository $productVariantRepository;
    protected ProductBatchRepository $productBatchRepository;

    /**
     * @param StockMovementRepository $stockMovementRepository
     * @param ProductVariantRepository $productVariantRepository
     * @param ProductBatchRepository $productBatchRepository
     */
    public function __construct(
        StockMovementRepository  $stockMovementRepository,
        ProductVariantRepository $productVariantRepository,
        ProductBatchRepository   $productBatchRepository
    )
    {
        $this->stockMovementRepository = $stockMovementRepository;
        $this->productVariantRepository = $productVariantRepository;
        $this->productBatchRepository = $productBatchRepository;
    }

    /**
     *
     * Summary: Retrieve all stock movements with pagination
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

            return $this->stockMovementRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching stock movements-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Record a stock movement
     *
     * @param array $stockMovementData
     * @return StockMovement
     * @throws Throwable
     */
    public function store(array $stockMovementData): StockMovement
    {
        try {
            DB::beginTransaction();

            $productVariant = $this->productVariantRepository->showForUpdate(
                TenantContextHelper::requireTenantId(),
                $stockMovementData['product_variant_id'],
                !in_array((int)$stockMovementData['type'], StockMovementConstant::MANUAL_TYPES, true)
            );

            $quantity = round((float)$stockMovementData['quantity'], 3);
            $currentStock = (float)$productVariant->stock_quantity;
            $balanceAfter = round($currentStock + $quantity, 3);

            if ($quantity == 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'The quantity must not be zero.',
                ]);
            }

            if ($balanceAfter < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Not enough stock for ' . $productVariant->sku . '. Only '
                        . $this->formatQuantity($currentStock) . ' available.',
                ]);
            }

            $parts = $quantity > 0
                ? $this->moveIn($productVariant, $stockMovementData, $quantity)
                : $this->moveOut($productVariant, $stockMovementData, -$quantity);

            $stockMovement = $this->recordMovements($productVariant, $stockMovementData, $parts);

            DB::commit();

            return $stockMovement;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating a stock movement-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Hand a production order's batch to the customer order it was made for, when that order
     * already took the variant from other batches (it was confirmed from stock before the products
     * were made): up to the given quantity goes back into the batches the order took (sale returns,
     * latest taken first) and is taken from the production batch instead (sales), so the order costs
     * what was made for it. Stock on hand doesn't change
     *
     * @param int $productVariantId
     * @param int $orderId
     * @param int $productionOrderId
     * @param float $maxQuantity
     * @param string $remarks
     * @return float the quantity handed over
     * @throws Throwable
     */
    public function moveOrderToProductionBatch(
        int    $productVariantId,
        int    $orderId,
        int    $productionOrderId,
        float  $maxQuantity,
        string $remarks
    ): float
    {
        try {
            DB::beginTransaction();

            $productVariant = $this->productVariantRepository->showForUpdate(
                TenantContextHelper::requireTenantId(),
                $productVariantId,
                true
            );

            $productionBatch = $this->productBatchRepository->findBySourceForUpdate(
                $productVariant->id,
                'production_order_id',
                $productionOrderId
            );

            if (!$productionBatch || $productionBatch->merged_into_id !== null) {
                DB::commit();

                return 0;
            }

            $remaining = min(round($maxQuantity, 3), (float)$productionBatch->quantity_left);
            $handedOver = 0;
            $parts = [];

            foreach ($this->heldBatches($productVariant, Order::class, $orderId) as $held) {
                if ($remaining <= self::QUANTITY_EPSILON) {
                    break;
                }

                if ($held['batch']->id === $productionBatch->id) {
                    continue;
                }

                $quantity = round(min($held['quantity'], $remaining), 3);

                $this->addToBatch($held['batch'], $quantity, $held['unit_cost']);
                $parts[] = $this->part($held['batch'], $quantity, $held['unit_cost'], StockMovementConstant::TYPE_SALE_RETURN);

                $this->takeFromBatch($productionBatch, $quantity);
                $parts[] = $this->part(
                    $productionBatch,
                    -$quantity,
                    (float)$productionBatch->unit_cost,
                    StockMovementConstant::TYPE_SALE
                );

                $remaining = round($remaining - $quantity, 3);
                $handedOver = round($handedOver + $quantity, 3);
            }

            if ($parts) {
                $this->recordMovements($productVariant, [
                    'product_variant_id' => $productVariant->id,
                    'type' => StockMovementConstant::TYPE_SALE,
                    'reference_type' => Order::class,
                    'reference_id' => $orderId,
                    'remarks' => $remarks,
                ], $parts);
            }

            DB::commit();

            return $handedOver;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while moving an order to its production batch-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Merge batches of one variant into a new batch at their weighted cost. Each batch is
     * emptied into it (batch merge movements), keeps its own record and points at the new one, which
     * takes the oldest batch's received date so it still leaves stock in turn
     *
     * @param array $productBatchIds
     * @param string|null $remarks
     * @return ProductBatch
     * @throws Throwable
     */
    public function mergeBatches(array $productBatchIds, string|null $remarks = null): ProductBatch
    {
        try {
            DB::beginTransaction();

            $tenantId = TenantContextHelper::requireTenantId();
            $productBatchIds = array_values(array_unique(array_map('intval', $productBatchIds)));
            sort($productBatchIds);

            if (count($productBatchIds) < 2) {
                throw ValidationException::withMessages([
                    'product_batch_ids' => 'Choose at least two batches to merge.',
                ]);
            }

            $firstBatch = $this->productBatchRepository->show($tenantId, $productBatchIds[0]);

            $productVariant = $this->productVariantRepository->showForUpdate(
                $tenantId,
                $firstBatch->product_variant_id,
                true
            );

            $productBatches = $this->productBatchRepository->manyForUpdate($tenantId, $productBatchIds);

            if ($productBatches->count() !== count($productBatchIds)) {
                throw ValidationException::withMessages([
                    'product_batch_ids' => 'One of the batches no longer exists.',
                ]);
            }

            $this->ensureMergeable($productBatches, $productVariant);

            $quantity = round((float)$productBatches->sum(fn(ProductBatch $batch) => (float)$batch->quantity_left), 3);
            $value = (float)$productBatches->sum(
                fn(ProductBatch $batch) => (float)$batch->quantity_left * (float)$batch->unit_cost
            );
            $unitCost = round($value / $quantity, 4);

            $mergedBatch = $this->productBatchRepository->store([
                'tenant_id' => $productVariant->tenant_id,
                'product_variant_id' => $productVariant->id,
                'origin' => ProductBatchConstant::ORIGIN_MERGE,
                'quantity' => $quantity,
                'quantity_left' => $quantity,
                'unit_cost' => $unitCost,
                'received_at' => $productBatches->min('received_at'),
                'remarks' => trim('Merged from ' . $productBatches->pluck('code')->implode(', ')
                    . ($remarks ? '. ' . $remarks : '')),
                'created_by' => Auth::id() ?? null,
            ]);

            $parts = [];

            foreach ($productBatches as $productBatch) {
                $batchQuantity = (float)$productBatch->quantity_left;

                $this->productBatchRepository->update($productBatch, [
                    'quantity_left' => 0,
                    'merged_into_id' => $mergedBatch->id,
                    'merged_at' => now(),
                ]);

                $parts[] = $this->part($productBatch, -$batchQuantity, (float)$productBatch->unit_cost);
            }

            $parts[] = $this->part($mergedBatch, $quantity, $unitCost);

            $this->recordMovements($productVariant, [
                'product_variant_id' => $productVariant->id,
                'type' => StockMovementConstant::TYPE_BATCH_MERGE,
                'reference_type' => ProductBatch::class,
                'reference_id' => $mergedBatch->id,
                'remarks' => 'Merged into ' . $mergedBatch->code,
            ], $parts);

            DB::commit();

            return $mergedBatch;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while merging product batches-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Refuse a merge of batches that aren't all open batches of the same variant, one still
     * being filled by a production order in progress, or batches with and without a cost together
     *
     * @param Collection $productBatches
     * @param ProductVariant $productVariant
     * @return void
     * @throws ValidationException
     */
    private function ensureMergeable(Collection $productBatches, ProductVariant $productVariant): void
    {
        foreach ($productBatches as $productBatch) {
            if ($productBatch->product_variant_id !== $productVariant->id) {
                throw ValidationException::withMessages([
                    'product_batch_ids' => 'Only batches of the same product variant can be merged.',
                ]);
            }

            if ($productBatch->merged_into_id !== null) {
                throw ValidationException::withMessages([
                    'product_batch_ids' => $productBatch->code . ' has already been merged.',
                ]);
            }

            if ((float)$productBatch->quantity_left <= 0) {
                throw ValidationException::withMessages([
                    'product_batch_ids' => $productBatch->code . ' is empty.',
                ]);
            }

            if ($productBatch->productionOrder
                && $productBatch->productionOrder->status === ProductionOrderConstant::STATUS_IN_PROGRESS) {
                throw ValidationException::withMessages([
                    'product_batch_ids' => $productBatch->code . ' is still being made in '
                        . $productBatch->productionOrder->code . '. Merge it once that is completed.',
                ]);
            }
        }

        $costed = $productBatches->filter(fn(ProductBatch $batch) => (float)$batch->unit_cost > 0)->count();

        if ($costed > 0 && $costed < $productBatches->count()) {
            throw ValidationException::withMessages([
                'product_batch_ids' => 'Batches without a cost can\'t be merged with batches that have one.',
            ]);
        }
    }

    /**
     *
     * Summary: Put stock into a batch and return the parts to record
     *
     * @param ProductVariant $productVariant
     * @param array $stockMovementData
     * @param float $quantity
     * @return array
     * @throws Exception
     */
    private function moveIn(ProductVariant $productVariant, array $stockMovementData, float $quantity): array
    {
        $type = (int)$stockMovementData['type'];
        $unitCost = $this->unitCostOf($stockMovementData);

        if (!empty($stockMovementData['product_batch_id'])) {
            $productBatch = $this->pickedBatch($productVariant, (int)$stockMovementData['product_batch_id']);
            $cost = $unitCost ?? (float)$productBatch->unit_cost;

            $this->addToBatch($productBatch, $quantity, $cost);

            return [$this->part($productBatch, $quantity, $cost)];
        }

        if ($type === StockMovementConstant::TYPE_SALE_RETURN
            && !empty($stockMovementData['reference_type'])
            && !empty($stockMovementData['reference_id'])) {
            return $this->returnToBatches($productVariant, $stockMovementData, $quantity);
        }

        [$sourceColumn, $sourceId] = $this->sourceOf($stockMovementData);

        if ($sourceColumn !== null) {
            $productBatch = $this->productBatchRepository->findBySourceForUpdate(
                $productVariant->id,
                $sourceColumn,
                $sourceId
            );

            if ($productBatch) {
                $cost = $unitCost ?? (float)$productBatch->unit_cost;

                if ($productBatch->merged_into_id !== null) {
                    $liveBatch = $this->liveBatch($productBatch);
                    $this->addToBatch($liveBatch, $quantity, $cost);

                    return [$this->part($liveBatch, $quantity, $cost)];
                }

                $this->poolIntoSource($productBatch, $quantity, $cost);

                return [$this->part($productBatch, $quantity, $cost)];
            }
        }

        $cost = $unitCost ?? (float)$productVariant->average_cost;

        $productBatch = $this->newBatch(
            $productVariant,
            ProductBatchConstant::ORIGIN_FOR_TYPE[$type] ?? ProductBatchConstant::ORIGIN_ADJUSTMENT,
            $quantity,
            $cost,
            $sourceColumn !== null ? [$sourceColumn => $sourceId] : []
        );

        return [$this->part($productBatch, $quantity, $cost)];
    }

    /**
     *
     * Summary: Take stock out of batches and return the parts to record
     *
     * @param ProductVariant $productVariant
     * @param array $stockMovementData
     * @param float $quantity
     * @return array
     * @throws Exception
     */
    private function moveOut(ProductVariant $productVariant, array $stockMovementData, float $quantity): array
    {
        $type = (int)$stockMovementData['type'];
        $unitCost = $this->unitCostOf($stockMovementData);

        if (!empty($stockMovementData['product_batch_id'])) {
            $productBatch = $this->pickedBatch($productVariant, (int)$stockMovementData['product_batch_id']);

            if ((float)$productBatch->quantity_left + self::QUANTITY_EPSILON < $quantity) {
                throw ValidationException::withMessages([
                    'product_batch_id' => 'Only ' . $this->formatQuantity((float)$productBatch->quantity_left)
                        . ' left in batch ' . $productBatch->code . '.',
                ]);
            }

            $this->takeFromBatch($productBatch, $quantity);

            return [$this->part($productBatch, -$quantity, (float)$productBatch->unit_cost)];
        }

        [$sourceColumn, $sourceId] = $this->sourceOf($stockMovementData);

        if ($sourceColumn !== null) {
            $productBatch = $this->productBatchRepository->findBySourceForUpdate(
                $productVariant->id,
                $sourceColumn,
                $sourceId
            );

            if ($productBatch) {
                $cost = $unitCost ?? (float)$productBatch->unit_cost;
                $liveBatch = $productBatch->merged_into_id !== null ? $this->liveBatch($productBatch) : $productBatch;

                if ((float)$liveBatch->quantity_left + self::QUANTITY_EPSILON < $quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Only ' . $this->formatQuantity((float)$liveBatch->quantity_left)
                            . ' of batch ' . $liveBatch->code . ' are still in stock; the rest has been sold or used.',
                    ]);
                }

                if ($liveBatch->id === $productBatch->id) {
                    $this->poolOutOfSource($productBatch, $quantity, $cost);
                } else {
                    $this->removeFromBatch($liveBatch, $quantity, $cost);
                }

                return [$this->part($liveBatch, -$quantity, $cost)];
            }
        }

        $orderId = $type === StockMovementConstant::TYPE_SALE
        && ($stockMovementData['reference_type'] ?? null) === Order::class
            ? (int)$stockMovementData['reference_id']
            : null;

        $parts = [];
        $remaining = $quantity;

        foreach ($this->productBatchRepository->openForUpdate($productVariant->id, $orderId) as $productBatch) {
            $take = round(min((float)$productBatch->quantity_left, $remaining), 3);

            $this->takeFromBatch($productBatch, $take);
            $parts[] = $this->part($productBatch, -$take, (float)$productBatch->unit_cost);

            $remaining = round($remaining - $take, 3);

            if ($remaining <= self::QUANTITY_EPSILON) {
                break;
            }
        }

        if ($remaining > self::QUANTITY_EPSILON) {
            throw ValidationException::withMessages([
                'quantity' => 'The batches of ' . $productVariant->sku . ' hold only '
                    . $this->formatQuantity(round($quantity - $remaining, 3)) . '.',
            ]);
        }

        return $parts;
    }

    /**
     *
     * Summary: Put a sale return back into the batches its order took the variant from, latest taken
     * first, at the cost it left at. What can't be traced to a batch (sold before batches existed)
     * goes into a new sale return batch at what it was sold at
     *
     * @param ProductVariant $productVariant
     * @param array $stockMovementData
     * @param float $quantity
     * @return array
     * @throws Exception
     */
    private function returnToBatches(ProductVariant $productVariant, array $stockMovementData, float $quantity): array
    {
        $parts = [];
        $remaining = $quantity;
        $untracedCost = null;

        foreach ($this->heldBatches(
            $productVariant,
            $stockMovementData['reference_type'],
            (int)$stockMovementData['reference_id'],
            $untracedCost
        ) as $held) {
            $returned = round(min($held['quantity'], $remaining), 3);

            $this->addToBatch($held['batch'], $returned, $held['unit_cost']);
            $parts[] = $this->part($held['batch'], $returned, $held['unit_cost']);

            $remaining = round($remaining - $returned, 3);

            if ($remaining <= self::QUANTITY_EPSILON) {
                return $parts;
            }
        }

        $cost = $untracedCost ?? (float)$productVariant->average_cost;
        $productBatch = $this->newBatch(
            $productVariant,
            ProductBatchConstant::ORIGIN_SALE_RETURN,
            $remaining,
            $cost
        );
        $parts[] = $this->part($productBatch, $remaining, $cost);

        return $parts;
    }

    /**
     *
     * Summary: The batches a document still holds stock of, followed through merges to the batch that
     * now has it, latest taken first, each with the quantity and the unit cost it left at. Sets the
     * unit cost of stock taken before batches existed, if any
     *
     * @param ProductVariant $productVariant
     * @param string $referenceType
     * @param int $referenceId
     * @param float|null $untracedCost
     * @return array<int, array{batch: ProductBatch, quantity: float, unit_cost: float}>
     * @throws Exception
     */
    private function heldBatches(
        ProductVariant $productVariant,
        string         $referenceType,
        int            $referenceId,
        float|null     &$untracedCost = null
    ): array
    {
        $held = [];

        foreach ($this->productBatchRepository->takenByReference(
            $productVariant->id,
            $referenceType,
            $referenceId
        ) as $row) {
            $quantity = (float)$row->quantity;

            if ($row->product_batch_id === null) {
                if ($quantity > self::QUANTITY_EPSILON) {
                    $untracedCost = round((float)$row->cost / $quantity, 4);
                }

                continue;
            }

            $liveBatch = $this->liveBatch($this->productBatchRepository->showForUpdate(
                $productVariant->tenant_id,
                $productVariant->id,
                (int)$row->product_batch_id
            ));

            $key = $liveBatch->id;
            $held[$key] = [
                'batch' => $liveBatch,
                'quantity' => round(($held[$key]['quantity'] ?? 0) + $quantity, 3),
                'cost' => ($held[$key]['cost'] ?? 0) + (float)$row->cost,
            ];
        }

        $result = [];

        foreach ($held as $entry) {
            if ($entry['quantity'] <= self::QUANTITY_EPSILON) {
                continue;
            }

            $result[] = [
                'batch' => $entry['batch'],
                'quantity' => $entry['quantity'],
                'unit_cost' => round(max($entry['cost'], 0) / $entry['quantity'], 4),
            ];
        }

        return $result;
    }

    /**
     *
     * Summary: Write one movement per batch part, keeping the running balance, then save the variant's
     * stock and its average cost worked out from its batches. Returns the last movement
     *
     * @param ProductVariant $productVariant
     * @param array $stockMovementData
     * @param array $parts
     * @return StockMovement
     * @throws Exception
     */
    private function recordMovements(ProductVariant $productVariant, array $stockMovementData, array $parts): StockMovement
    {
        $balance = (float)$productVariant->stock_quantity;
        $stockMovement = null;

        foreach ($parts as $part) {
            $balance = round($balance + $part['quantity'], 3);

            $stockMovement = $this->stockMovementRepository->store([
                'tenant_id' => $productVariant->tenant_id,
                'product_variant_id' => $productVariant->id,
                'product_batch_id' => $part['batch']->id,
                'type' => $part['type'] ?? (int)$stockMovementData['type'],
                'quantity' => $part['quantity'],
                'balance_after' => $balance,
                'unit_cost' => $part['unit_cost'],
                'reference_type' => $stockMovementData['reference_type'] ?? null,
                'reference_id' => $stockMovementData['reference_id'] ?? null,
                'remarks' => $stockMovementData['remarks'] ?? null,
                'created_by' => Auth::id() ?? null,
            ]);
        }

        $this->productVariantRepository->updateStock(
            $productVariant,
            $balance,
            $this->averageCost($productVariant)
        );

        return $stockMovement;
    }

    /**
     *
     * Summary: The variant's average cost from its batches that hold costed stock. With none, the last
     * average is kept (an estimate for what is made or bought next)
     *
     * @param ProductVariant $productVariant
     * @return float
     * @throws Exception
     */
    private function averageCost(ProductVariant $productVariant): float
    {
        $costedStock = $this->productBatchRepository->costedStock($productVariant->id);

        if ($costedStock['quantity'] <= self::QUANTITY_EPSILON) {
            return (float)$productVariant->average_cost;
        }

        return round($costedStock['value'] / $costedStock['quantity'], 4);
    }

    /**
     *
     * Summary: The batch picked by hand for a manual movement: it must be one of the variant's batches
     * that hasn't been merged away
     *
     * @param ProductVariant $productVariant
     * @param int $productBatchId
     * @return ProductBatch
     * @throws Exception
     */
    private function pickedBatch(ProductVariant $productVariant, int $productBatchId): ProductBatch
    {
        try {
            $productBatch = $this->productBatchRepository->showForUpdate(
                $productVariant->tenant_id,
                $productVariant->id,
                $productBatchId
            );

        } catch (ModelNotFoundException) {
            throw ValidationException::withMessages([
                'product_batch_id' => 'Choose a batch of this product.',
            ]);
        }

        if ($productBatch->merged_into_id !== null) {
            $liveBatch = $this->liveBatch($productBatch);

            throw ValidationException::withMessages([
                'product_batch_id' => $productBatch->code . ' was merged into ' . $liveBatch->code . '. Choose that batch.',
            ]);
        }

        return $productBatch;
    }

    /**
     *
     * Summary: Follow a merged batch to the batch that now holds its stock
     *
     * @param ProductBatch $productBatch
     * @return ProductBatch
     * @throws Exception
     */
    private function liveBatch(ProductBatch $productBatch): ProductBatch
    {
        $guard = 0;

        while ($productBatch->merged_into_id !== null && $guard++ < 50) {
            $productBatch = $this->productBatchRepository->showForUpdate(
                $productBatch->tenant_id,
                $productBatch->product_variant_id,
                $productBatch->merged_into_id
            );
        }

        return $productBatch;
    }

    /**
     *
     * Summary: Start a new batch holding the quantity at the unit cost
     *
     * @param ProductVariant $productVariant
     * @param int $origin
     * @param float $quantity
     * @param float $unitCost
     * @param array $source production_order_id or purchase_item_id
     * @return ProductBatch
     * @throws Exception
     */
    private function newBatch(
        ProductVariant $productVariant,
        int            $origin,
        float          $quantity,
        float          $unitCost,
        array          $source = []
    ): ProductBatch
    {
        return $this->productBatchRepository->store($source + [
                'tenant_id' => $productVariant->tenant_id,
                'product_variant_id' => $productVariant->id,
                'origin' => $origin,
                'quantity' => $quantity,
                'quantity_left' => $quantity,
                'unit_cost' => round(max($unitCost, 0), 4),
                'received_at' => now(),
                'created_by' => Auth::id() ?? null,
            ]);
    }

    /**
     *
     * Summary: Put units back into a batch (a return, a hand adjustment). At the batch's own cost
     * nothing changes; at another cost it blends into what the batch holds
     *
     * @param ProductBatch $productBatch
     * @param float $quantity
     * @param float $unitCost
     * @return void
     * @throws Exception
     */
    private function addToBatch(ProductBatch $productBatch, float $quantity, float $unitCost): void
    {
        $left = max((float)$productBatch->quantity_left, 0);
        $batchCost = (float)$productBatch->unit_cost;
        $leftAfter = round($left + $quantity, 3);

        $cost = match (true) {
            abs($unitCost - $batchCost) < 0.00005 => $batchCost,
            $left <= self::QUANTITY_EPSILON => $unitCost,
            default => ($left * $batchCost + $quantity * $unitCost) / $leftAfter,
        };

        $this->productBatchRepository->update($productBatch, [
            'quantity_left' => $leftAfter,
            'unit_cost' => round(max($cost, 0), 4),
        ]);
    }

    /**
     *
     * Summary: Take units out of a batch at its own cost
     *
     * @param ProductBatch $productBatch
     * @param float $quantity
     * @return void
     * @throws Exception
     */
    private function takeFromBatch(ProductBatch $productBatch, float $quantity): void
    {
        $this->productBatchRepository->update($productBatch, [
            'quantity_left' => max(round((float)$productBatch->quantity_left - $quantity, 3), 0),
        ]);
    }

    /**
     *
     * Summary: Take units out of the batch they were merged into at the cost they went in at, taking
     * that cost back out of the batch's blend
     *
     * @param ProductBatch $productBatch
     * @param float $quantity
     * @param float $unitCost
     * @return void
     * @throws Exception
     */
    private function removeFromBatch(ProductBatch $productBatch, float $quantity, float $unitCost): void
    {
        $left = (float)$productBatch->quantity_left;
        $batchCost = (float)$productBatch->unit_cost;
        $leftAfter = max(round($left - $quantity, 3), 0);

        $cost = $leftAfter > self::QUANTITY_EPSILON
            ? ($left * $batchCost - $quantity * $unitCost) / $leftAfter
            : $batchCost;

        $this->productBatchRepository->update($productBatch, [
            'quantity_left' => $leftAfter,
            'unit_cost' => round(max($cost, 0), 4),
        ]);
    }

    /**
     *
     * Summary: Add what a source (a production receipt) puts into its own batch. The batch costs the
     * average of everything its source put in, and the units already sold or adjusted out of it take
     * that cost too, so the orders they went to cost exactly what was made
     *
     * @param ProductBatch $productBatch
     * @param float $quantity
     * @param float $unitCost
     * @return void
     * @throws Exception
     */
    private function poolIntoSource(ProductBatch $productBatch, float $quantity, float $unitCost): void
    {
        $sourced = max((float)$productBatch->quantity, 0);
        $batchCost = (float)$productBatch->unit_cost;
        $sourcedAfter = round($sourced + $quantity, 3);

        $cost = $sourced <= self::QUANTITY_EPSILON
            ? $unitCost
            : ($sourced * $batchCost + $quantity * $unitCost) / $sourcedAfter;

        $this->resetSourceBatch(
            $productBatch,
            $sourcedAfter,
            round((float)$productBatch->quantity_left + $quantity, 3),
            round(max($cost, 0), 4)
        );
    }

    /**
     *
     * Summary: Take back what a source put into its own batch (a deleted receipt, a cancelled production
     * or purchase), at the cost it went in at; what is left of the batch is re-costed as above
     *
     * @param ProductBatch $productBatch
     * @param float $quantity
     * @param float $unitCost
     * @return void
     * @throws Exception
     */
    private function poolOutOfSource(ProductBatch $productBatch, float $quantity, float $unitCost): void
    {
        $sourced = (float)$productBatch->quantity;
        $batchCost = (float)$productBatch->unit_cost;
        $sourcedAfter = max(round($sourced - $quantity, 3), 0);

        $cost = $sourcedAfter > self::QUANTITY_EPSILON
            ? ($sourced * $batchCost - $quantity * $unitCost) / $sourcedAfter
            : $batchCost;

        $this->resetSourceBatch(
            $productBatch,
            $sourcedAfter,
            max(round((float)$productBatch->quantity_left - $quantity, 3), 0),
            round(max($cost, 0), 4)
        );
    }

    /**
     *
     * Summary: Save a source batch's quantities and cost, re-costing its movements when the cost changed
     *
     * @param ProductBatch $productBatch
     * @param float $quantity
     * @param float $quantityLeft
     * @param float $unitCost
     * @return void
     * @throws Exception
     */
    private function resetSourceBatch(
        ProductBatch $productBatch,
        float        $quantity,
        float        $quantityLeft,
        float        $unitCost
    ): void
    {
        $costChanged = abs($unitCost - (float)$productBatch->unit_cost) >= 0.00005;

        $this->productBatchRepository->update($productBatch, [
            'quantity' => $quantity,
            'quantity_left' => $quantityLeft,
            'unit_cost' => $unitCost,
        ]);

        if ($costChanged) {
            $this->productBatchRepository->recostMovements($productBatch->id, $unitCost);
        }
    }

    /**
     *
     * Summary: A part of a movement: the batch, the signed quantity, the unit cost it moved at and,
     * when it differs from the movement's, its type
     *
     * @param ProductBatch $productBatch
     * @param float $quantity
     * @param float $unitCost
     * @param int|null $type
     * @return array
     */
    private function part(ProductBatch $productBatch, float $quantity, float $unitCost, int|null $type = null): array
    {
        return [
            'batch' => $productBatch,
            'quantity' => round($quantity, 3),
            'unit_cost' => round($unitCost, 4),
            'type' => $type,
        ];
    }

    /**
     *
     * Summary: The source a movement belongs to: a production order or a purchase line, or none
     *
     * @param array $stockMovementData
     * @return array{0: string|null, 1: int|null}
     */
    private function sourceOf(array $stockMovementData): array
    {
        foreach (['production_order_id', 'purchase_item_id'] as $sourceColumn) {
            if (!empty($stockMovementData[$sourceColumn])) {
                return [$sourceColumn, (int)$stockMovementData[$sourceColumn]];
            }
        }

        return [null, null];
    }

    /**
     *
     * Summary: The unit cost a movement was given, or null
     *
     * @param array $stockMovementData
     * @return float|null
     */
    private function unitCostOf(array $stockMovementData): float|null
    {
        return isset($stockMovementData['unit_cost']) && $stockMovementData['unit_cost'] !== ''
            ? round((float)$stockMovementData['unit_cost'], 4)
            : null;
    }

    /**
     *
     * Summary: A quantity without trailing zeros
     *
     * @param float $quantity
     * @return string
     */
    private function formatQuantity(float $quantity): string
    {
        return rtrim(rtrim(number_format($quantity, 3, '.', ''), '0'), '.');
    }
}
