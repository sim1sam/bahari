<?php

namespace App\Services;

use App\Models\CostCalculationSetting;
use App\Models\ShippingCharge;

/**
 * Exact copy of London2Dhaka ContentPriceCalculationService formula.
 * Input: UK price in GBP (£). Output: BDT prices.
 * Threshold £10. Flat +600. No product-factor adjustment.
 */
class LondonContentPriceCalculationService
{
    /**
     * @return array{retail: float, wholesale: float, reselling: float, procurement: float, service_charge: float}
     */
    public function calculate(?int $categoryId, float $priceGbp): array
    {
        // London UI uses whole pounds only.
        $priceGbp = (float) (int) round($priceGbp);

        if (! $categoryId || $priceGbp <= 0) {
            return $this->emptyPrices();
        }

        $category = ShippingCharge::query()
            ->forL2d()
            ->whereKey($categoryId)
            ->first();
        if (! $category) {
            return $this->emptyPrices();
        }

        $conversionRate = $this->resolveConversionRate();
        $shippingCharge = (float) ($category->retail_rate ?? 0);

        // Cost multipliers on conversion rate (threshold £10)
        if ($priceGbp < 10) {
            $cmRR = 0.5;
            $cmRS = 0.3;
            $cmWS = 0.2;
        } else {
            $cmRR = 0.3;
            $cmRS = 0.2;
            $cmWS = 0.12;
        }

        $acrRR = $conversionRate + ($conversionRate * $cmRR);
        $acrRS = $conversionRate + ($conversionRate * $cmRS);
        $acrWS = $conversionRate + ($conversionRate * $cmWS);

        $icRR = $this->roundToNearest50(($priceGbp * $acrRR) + $shippingCharge + 600);
        $icRS = $this->roundToNearest50(($priceGbp * $acrRS) + $shippingCharge + 600);
        $icWS = $this->roundToNearest50(($priceGbp * $acrWS) + $shippingCharge + 600);

        // Customer-facing retail = IC_RR (product-factor adjustment removed)
        $finalRR = $icRR;
        $procurementCost = $this->calculateProcurementCost($icWS);

        return [
            'retail' => $finalRR,
            'wholesale' => $icWS,
            'reselling' => $icRS,
            'procurement' => $procurementCost,
            'service_charge' => $finalRR - $procurementCost,
        ];
    }

    /** Procurement cost from wholesale: wholesale minus 2%, rounded to nearest 5. */
    public function calculateProcurementCost(float $wholesalePrice): float
    {
        return $this->roundToNearest5($wholesalePrice * 0.98);
    }

    public function formatBdtPrice(float $price): string
    {
        return 'BDT '.number_format($price, 0, '.', ',').'/-';
    }

    public function resolveConversionRate(): float
    {
        return CostCalculationSetting::resolveGbpConversionRate();
    }

    /** @return array{retail: float, wholesale: float, reselling: float, procurement: float, service_charge: float} */
    private function emptyPrices(): array
    {
        return [
            'retail' => 0.0,
            'wholesale' => 0.0,
            'reselling' => 0.0,
            'procurement' => 0.0,
            'service_charge' => 0.0,
        ];
    }

    private function roundToNearest5(float $value): float
    {
        return round($value / 5) * 5;
    }

    private function roundToNearest50(float $value): float
    {
        return round($value / 50) * 50;
    }
}
