<?php

namespace App\Services;

use App\Models\Item;

class PricingService
{
    /**
     * Calculate estimated order price and area based on item pricing mode.
     *
     * @return array{area_sqm: float|null, unit_price: float, estimated_price: float}
     */
    public function calculateEstimate(?Item $item, int $quantity, ?float $widthM, ?float $heightM): array
    {
        $qty = max(1, $quantity);
        $area = ($widthM && $heightM) ? round($widthM * $heightM, 2) : null;

        if (! $item) {
            return [
                'area_sqm' => $area,
                'unit_price' => 0.0,
                'estimated_price' => 0.0,
            ];
        }

        $unitPrice = (float) $item->base_price;

        if ($item->pricing_mode === 'per_sqm') {
            $effectiveArea = $area ?? 1.0;
            $estimated = round($effectiveArea * $unitPrice * $qty, 2);

            return [
                'area_sqm' => $area,
                'unit_price' => $unitPrice,
                'estimated_price' => $estimated,
            ];
        }

        if ($item->pricing_mode === 'tiered' && is_array($item->tiers_json) && count($item->tiers_json) > 0) {
            $tiers = collect($item->tiers_json)->sortBy('min_qty');
            foreach ($tiers as $tier) {
                if ($qty >= (int) ($tier['min_qty'] ?? 0)) {
                    $unitPrice = (float) ($tier['price'] ?? $unitPrice);
                }
            }
        }

        return [
            'area_sqm' => $area,
            'unit_price' => round($unitPrice, 2),
            'estimated_price' => round($unitPrice * $qty, 2),
        ];
    }

    public static function defaultWastageForActivity(string $activityType): float
    {
        return match ($activityType) {
            'offset' => 5.00,
            'screen' => 3.00,
            'signage' => 2.00,
            default => 1.50,
        };
    }
}
