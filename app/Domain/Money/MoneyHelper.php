<?php

namespace App\Domain\Money;

final class MoneyHelper
{
    public const USDT_TO_INR_RATE = 83.5;

    public static function uscToInr(int $usc): float
    {
        return ($usc / 100) * self::USDT_TO_INR_RATE;
    }

    public static function inrToUsc(float $inr): int
    {
        return (int) round(($inr / self::USDT_TO_INR_RATE) * 100);
    }

    public static function formatUsdt(int $usc): string
    {
        return number_format($usc / 100, 2) . ' USDT';
    }

    public static function formatInr(int $usc): string
    {
        return 'INR ' . number_format(self::uscToInr($usc), 2);
    }

    public static function formatBoth(int $usc): string
    {
        return self::formatUsdt($usc) . ' (' . self::formatInr($usc) . ')';
    }
}
