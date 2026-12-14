<?php

use Mc0de\Invoices\Invoice;

it('defaults to tax excluded', function () {
    expect(config('invoices.prices_include_tax'))->toBeFalse()
        ->and(Invoice::make()->arePricesTaxInclusive())->toBeFalse();
});

it('opts in to tax included prices through config', function () {
    config(['invoices.prices_include_tax' => true]);

    $invoice = invoiceWith(item(12.10)->taxByPercent(21))->calculate();

    expect($invoice->arePricesTaxInclusive())->toBeTrue()
        ->and($invoice->total_taxes)->toBeMinorUnits(210)
        ->and($invoice->total_amount)->toBeMinorUnits(1210);
});

it('falls back to tax excluded when the config key is missing', function () {
    config()->offsetUnset('invoices.prices_include_tax');

    expect(Invoice::make()->arePricesTaxInclusive())->toBeFalse();
});

it('lets the per invoice switch override the config', function () {
    config(['invoices.prices_include_tax' => true]);

    $invoice = invoiceWith(item(12.10)->taxByPercent(21))->pricesIncludeTax(false)->calculate();

    expect($invoice->arePricesTaxInclusive())->toBeFalse()
        ->and($invoice->total_taxes)->toBeMinorUnits(254)
        ->and($invoice->total_amount)->toBeMinorUnits(1464);
});
