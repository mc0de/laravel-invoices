<?php

namespace Mc0de\Invoices\Support;

final class Money
{
    /**
     * Convert a major-unit amount to integer minor units.
     */
    public static function toMinor(float $amount, int $decimals): int
    {
        return (int) round($amount * 10 ** $decimals);
    }

    /**
     * Convert integer minor units to a major-unit amount.
     */
    public static function toMajor(int $minor, int $decimals): float
    {
        return $minor / 10 ** $decimals;
    }

    /**
     * Percentage of an amount, rounded to the nearest minor unit.
     */
    public static function percentOf(int $amount, float $rate): int
    {
        return (int) round($amount * $rate / 100);
    }

    /**
     * Tax contained in a tax-inclusive gross amount.
     */
    public static function includedTaxOf(int $gross, float $rate): int
    {
        return (int) round($gross * $rate / (100 + $rate));
    }

    /**
     * Split a total proportionally to the weights using the largest remainder method.
     *
     * Ties on the remainder go to the larger weight, then to the earlier key.
     *
     * @param  array<int,int>  $weights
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
}
