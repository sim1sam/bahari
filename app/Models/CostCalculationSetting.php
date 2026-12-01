<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CostCalculationSetting extends Model
{
    protected $fillable = [
        'conversion_rate',
        'gbp_conversion_rate',
        'default_price_inr',
        'karachi_addition',
        'karachi_divider',
        'karachi_margin_retail',
        'karachi_margin_reselling',
        'karachi_margin_wholesale',
        'karachi_round_off',
    ];

    protected function casts(): array
    {
        return [
            'conversion_rate' => 'decimal:2',
            'gbp_conversion_rate' => 'decimal:2',
            'default_price_inr' => 'decimal:2',
            'karachi_addition' => 'integer',
            'karachi_divider' => 'decimal:2',
            'karachi_margin_retail' => 'decimal:2',
            'karachi_margin_reselling' => 'decimal:2',
            'karachi_margin_wholesale' => 'decimal:2',
            'karachi_round_off' => 'integer',
        ];
    }

    public static function getSetting(): self
    {
        return self::query()->firstOrCreate([], [
            'conversion_rate' => 1.45,
            'gbp_conversion_rate' => 180,
            'karachi_addition' => 600,
            'karachi_divider' => 2,
            'karachi_margin_retail' => 30,
            'karachi_margin_reselling' => 20,
            'karachi_margin_wholesale' => 10,
            'karachi_round_off' => 50,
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

    /**
     * Karachi2Dhaka / Ka2D pricing params (live defaults).
     *
     * @return array{addition: int, divider: float, margin_retail: float, margin_reselling: float, margin_wholesale: float, round_off: int}
     */
    public static function resolveKarachiSettings(): array
    {
        $s = static::getSetting();
        $divider = (float) ($s->karachi_divider ?? 2);

        return [
            'addition' => (int) ($s->karachi_addition ?? 600),
            'divider' => $divider > 0 ? $divider : 2.0,
            'margin_retail' => (float) ($s->karachi_margin_retail ?? 30),
            'margin_reselling' => (float) ($s->karachi_margin_reselling ?? 20),
            'margin_wholesale' => (float) ($s->karachi_margin_wholesale ?? 10),
            'round_off' => (int) ($s->karachi_round_off ?? 50),
        ];
    }
}
