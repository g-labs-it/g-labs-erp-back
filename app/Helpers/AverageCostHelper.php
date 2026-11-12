<?php

namespace App\Helpers;

class AverageCostHelper
{
    /**
     *
     * Summary: The weighted average unit cost after a stock movement. A movement with a unit cost
     * (opening stock, stock in, purchase) blends it into the average; a movement out with a unit
     * cost (purchase return) takes that cost back out, so cancelling a purchase undoes its effect.
     * A movement without a unit cost (sale, sale return, adjustment) moves stock at the current
     * average and leaves it unchanged. When nothing is left the last average is kept, and stock
     * without an average takes the cost of the first costed stock in
     *
     * @param float $currentStock
     * @param float $currentAverage
     * @param float $quantity
     * @param float|null $unitCost
     * @return float
     */
    public static function after(
        float      $currentStock,
        float      $currentAverage,
        float      $quantity,
        float|null $unitCost
    ): float
    {
        if ($unitCost === null) {
            return $currentAverage;
        }

        $stockBefore = max($currentStock, 0);
        $stockAfter = $stockBefore + $quantity;

        if ($stockAfter <= 0) {
            return $quantity > 0 ? round($unitCost, 4) : $currentAverage;
        }

        // Stock with no average yet (held before costing existed) has an unknown cost, so the first
        // costed stock in sets the average rather than being diluted by it
        if ($stockBefore <= 0 || ($quantity > 0 && $currentAverage <= 0)) {
            return round($unitCost, 4);
        }

        $average = ($stockBefore * $currentAverage + $quantity * $unitCost) / $stockAfter;

        return round(max($average, 0), 4);
    }
}
