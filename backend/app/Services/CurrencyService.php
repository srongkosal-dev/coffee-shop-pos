<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Dollar ↔ riel conversion. The smallest riel note in daily use is 100,
 * so riel amounts are rounded to the nearest 100 (set in Settings).
 */
class CurrencyService
{
    public const DEFAULT_RATE = 4100;
    public const DEFAULT_STEP = 100;

    /** Riel per 1 USD from Settings. */
    public function rate(): float
    {
        $rate = (float) Setting::get('exchange_rate', (string) self::DEFAULT_RATE);

        return $rate > 0 ? $rate : self::DEFAULT_RATE;
    }

    public function step(): int
    {
        $step = (int) Setting::get('khr_rounding', (string) self::DEFAULT_STEP);

        return $step > 0 ? $step : self::DEFAULT_STEP;
    }

    /** USD → riel, rounded to the nearest note (e.g. $5.50 × 4100 = 22,550 → 22,600). */
    public function toKhr(float $usd, float $rate): int
    {
        $step = $this->step();

        return (int) (round($usd * $rate / $step) * $step);
    }

    /** Riel → USD (cents). */
    public function toUsd(float $khr, float $rate): float
    {
        return round($khr / $rate, 2);
    }
}
