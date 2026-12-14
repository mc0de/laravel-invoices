<?php

use Mc0de\Invoices\Support\Money;

it('converts to and from minor units', function (float $amount, int $decimals, int $minor) {
    expect(Money::toMinor($amount, $decimals))->toBe($minor)
        ->and(Money::toMajor($minor, $decimals))->toBe(round($amount, $decimals));
})->with([[9.99, 2, 999], [0.1 + 0.2, 2, 30], [1500.0, 0, 1500], [1.234, 3, 1234], [999999.99 * 1000, 2, 99999999000]]);

it('computes percentages and included tax', function () {
    expect(Money::percentOf(1000, 21))->toBe(210)
        ->and(Money::percentOf(999, 5.5))->toBe(55)
        ->and(Money::includedTaxOf(1210, 21))->toBe(210)
        ->and(Money::includedTaxOf(999, 21))->toBe(173)
        ->and(Money::includedTaxOf(1000, 0))->toBe(0);
});

it('allocates exactly with largest remainders', function (int $total, array $weights, array $expected) {
    $shares = Money::allocate($total, $weights);
    expect($shares)->toBe($expected)->and(array_sum($shares))->toBe($total);
})->with([
    'remainder cents' => [100, [10, 10, 10], [34, 33, 33]],
    'tie goes to larger weight' => [1, [5, 10], [0, 1]],
    'equal tie goes to first' => [1, [7, 7], [1, 0]],
    'zero weight gets nothing' => [50, [0, 100, 100], [0, 25, 25]],
    'proportional' => [300, [100, 200], [100, 200]],
    'zero total' => [0, [3, 4], [0, 0]],
]);

it('preserves weight keys when allocating', function () {
    expect(Money::allocate(10, ['a' => 1, 'b' => 1]))->toBe(['a' => 5, 'b' => 5]);
});

it('rounds exact halves away from zero despite float noise', function () {
    expect(Money::toMinor(1.005, 2))->toBe(101)
        ->and(Money::toMinor(0.285, 2))->toBe(29)
        ->and(Money::percentOf(11000, 0.35))->toBe(39)
        ->and(Money::multiply(10, 1.15))->toBe(12)
        ->and(Money::multiply(90, 0.35))->toBe(32)
        ->and(Money::multiply(-10, 1.15))->toBe(-12);
});

it('multiplies like exact integer arithmetic', function (float $quantity) {
    $scaledQuantity = (int) round($quantity * 1000);

    for ($price = 1; $price <= 2000; $price++) {
        $exact = intdiv($price * $scaledQuantity + 500, 1000);

        expect(Money::multiply($price, $quantity))->toBe($exact);
    }
})->with([0.35, 0.7, 1.15, 2.55, 0.333, 2.75]);

it('gives the sign of an amount, counting zero as positive', function () {
    expect(Money::signOf(-1))->toBe(-1)
        ->and(Money::signOf(0))->toBe(1)
        ->and(Money::signOf(5))->toBe(1);
});
