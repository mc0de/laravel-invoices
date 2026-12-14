<?php

namespace Mc0de\Invoices\Support;

final class Money
{
    /**
     * Convert a major-unit amount to integer minor units.
     */
    public static function toMinor(float $amount, int $decimals): int
    {
        return self::roundToInt($amount * 10 ** $decimals);
    }

    /**
     * Convert integer minor units to a major-unit amount.
     */
    public static function toMajor(int $minor, int $decimals): float
    {
        return $minor / 10 ** $decimals;
    }

    /**
     * Minor units times a factor (such as a quantity), rounded to the nearest minor unit.
     */
    public static function multiply(int $minor, float $factor): int
    {
        return self::roundToInt($minor * $factor);
    }

    /**
     * Percentage of an amount, rounded to the nearest minor unit.
     */
    public static function percentOf(int $amount, float $rate): int
    {
        return self::roundToInt($amount * $rate / 100);
    }

    /**
     * Tax contained in a tax-inclusive gross amount.
     */
    public static function includedTaxOf(int $gross, float $rate): int
    {
        return self::roundToInt($gross * $rate / (100 + $rate));
    }

    /**
     * -1 for a negative (credit) amount, otherwise 1.
     */
    public static function signOf(int $minor): int
    {
        if ($minor < 0) {
            return -1;
        }

        return 1;
    }

    /**
     * Split a total proportionally to the weights using the largest remainder method.
     *
     * Ties on the remainder go to the larger weight, then to the earlier key.
     * Each total × weight product must fit in PHP_INT_MAX (about 9.2 × 10^18), which
     * holds for amounts up to the billions in minor units.
     *
     * @param  int  $total  Non-negative amount to split.
     * @param  array<int,int>  $weights  Non-negative weights.
     * @return array<int,int>
     */
    public static function allocate(int $total, array $weights): array
    {
        $sum = array_sum($weights);
        $shares = array_map(static fn (int $weight): int => 0, $weights);

        if ($total === 0 || $sum === 0) {
            return $shares;
        }

        $remainders = [];
        foreach ($weights as $key => $weight) {
            $shares[$key] = intdiv($total * $weight, $sum);
            $remainders[$key] = ($total * $weight) % $sum;
        }

        $keys = array_keys($weights);
        usort($keys, static function (int|string $a, int|string $b) use ($remainders, $weights): int {
            return [$remainders[$b], $weights[$b]] <=> [$remainders[$a], $weights[$a]];
        });

        $leftover = $total - array_sum($shares);
        foreach (array_slice($keys, 0, $leftover) as $key) {
            $shares[$key]++;
        }

        return $shares;
    }

    /**
     * Round half away from zero after snapping off float noise.
     *
     * Snapping to 6 decimals first turns products such as 90 × 0.35 = 31.499999999999996
     * back into the exact half they represent.
     */
    private static function roundToInt(float $value): int
    {
        return (int) round(round($value, 6));
    }
}
