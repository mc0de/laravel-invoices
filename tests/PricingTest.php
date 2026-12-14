<?php

use Mc0de\Invoices\Services\PricingService;

test('discount value', function () {
    expect(PricingService::applyDiscount(49.99, 9.555, 2))->toEqual(40.44);
});

test('discount rate', function () {
    expect(PricingService::applyDiscount(49.99, 15.666, 2, true))->toEqual(42.16);
});

test('tax value', function () {
    expect(PricingService::applyTax(49.99856, 10.11111, 2))->toEqual(60.11);
});

test('tax rate', function () {
    expect(PricingService::applyTax(49.99, 21, 2, true))->toEqual(60.49);
});

test('quantity price', function () {
    expect(PricingService::applyQuantity(25.55, 0.5, 2))->toEqual(12.78);
});
