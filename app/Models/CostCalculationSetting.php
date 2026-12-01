<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CostCalculationSetting extends Model
{
    protected $fillable = [
        'conversion_rate',
        'gbp_conversion_rate',
        'default_price_inr',
    ];

    protected function casts(): array
    {
        return [
            'conversion_rate' => 'decimal:2',
            'gbp_conversion_rate' => 'decimal:2',
            'default_price_inr' => 'decimal:2',
        ];
    }

    public static function getSetting(): self
    {
        return self::query()->firstOrCreate([], [
            'conversion_rate' => 1.45,
            'gbp_conversion_rate' => 180,
        ]);
    }

    /** INR → BDT (K2D / Kolkata). */
    public static function resolveConversionRate(): float
    {
        $rate = (float) (static::getSetting()->conversion_rate ?? 0);

        return $rate > 0 ? round($rate, 2) : 1.45;
    }

    /** GBP → BDT (L2D / London2Dhaka). */
    public static function resolveGbpConversionRate(): float
    {
        $rate = (float) (static::getSetting()->gbp_conversion_rate ?? 0);

        return $rate > 0 ? round($rate, 2) : 180.0;
    }
}
