<?php

namespace App\Services;

use App\Models\CostCalculationSetting;
use App\Models\ShippingCharge;

/**
 * Exact Karachi2Dhaka / p2k PricingCalculator formula.
 * Input: PKR. Output: BDT retail / wholesale / reselling.
 *
 * buying = round((pkr + addition) / divider)
 * cogs   = buying + shipping
 * price  = round50(cogs + margin% + round_off)
 */
class KarachiContentPriceCalculationService
{
    /**
     * @return array{retail: float, wholesale: float, reselling: float, procurement: float, service_charge: float}
     */
    public function calculate(?int $categoryId, float $pricePkr): array
    {
        $pricePkr = (int) round($pricePkr);

        if (! $categoryId || $pricePkr <= 0) {
            return $this->emptyPrices();
        }

        $category = ShippingCharge::query()
            ->forKa2d()
            ->whereKey($categoryId)
            ->first();

        if (! $category) {
            return $this->emptyPrices();
        }

        $settings = CostCalculationSetting::resolveKarachiSettings();
        $shipping = (float) ($category->retail_rate ?? 0);

        $retail = $this->tierPrice($pricePkr, $shipping, (float) $settings['margin_retail'], $settings);
        $wholesale = $this->tierPrice($pricePkr, $shipping, (float) $settings['margin_wholesale'], $settings);
        $reselling = $this->tierPrice($pricePkr, $shipping, (float) $settings['margin_reselling'], $settings);
        $procurement = $this->calculateProcurementCost($wholesale);

        return [
            'retail' => (float) $retail,
            'wholesale' => (float) $wholesale,
            'reselling' => (float) $reselling,
            'procurement' => $procurement,
            'service_charge' => (float) ($retail - $procurement),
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

    /**
     * @return array{addition: int, divider: float, margin_retail: float, margin_reselling: float, margin_wholesale: float, round_off: int}
     */
    public function resolveSettings(): array
    {
        return CostCalculationSetting::resolveKarachiSettings();
    }

    /**
     * @param  array{addition: int, divider: float, round_off: int}  $settings
     */
    private function tierPrice(int $pricePkr, float $shippingCost, float $marginPercent, array $settings): int
    {
        $addition = (int) $settings['addition'];
        $divider = (float) $settings['divider'];
        if ($divider <= 0) {
            $divider = 1;
        }

        $roundOff = (int) $settings['round_off'];

        $buyingCost = (int) round(($pricePkr + $addition) / $divider);
        $costOfGoodsSold = $buyingCost + (int) round($shippingCost);
        $marginAmount = (int) round($costOfGoodsSold * ($marginPercent / 100));
        $subtotal = $costOfGoodsSold + $marginAmount + $roundOff;

        return (int) (round($subtotal / 50) * 50);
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
}
