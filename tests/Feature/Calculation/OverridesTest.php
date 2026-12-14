<?php

use Mc0de\Invoices\Exceptions\ConflictingAdjustmentException;

it('taxes an overridden taxable amount at the invoice rate (bug 2)', function () {
    $invoice = invoiceWith(item(100.00))->taxRate(21)->overrideTotals(taxableAmount: 100)->calculate();

    expect($invoice->taxable_amount)->toBeMinorUnits(10000)
        ->and($invoice->total_taxes)->toBeMinorUnits(2100)
        ->and($invoice->total_amount)->toBeMinorUnits(12100);

    expectInvoiceAddsUp($invoice);
});

it('matches overrideTotals with the deprecated taxableAmount alias', function () {
    $invoice = invoiceWith(item(100.00))->taxRate(21)->taxableAmount(100)->calculate();

    expect($invoice->getTotalsOverrides()['taxableAmount'])->toBe(100.0)
        ->and($invoice->taxable_amount)->toBeMinorUnits(10000)
        ->and($invoice->total_taxes)->toBeMinorUnits(2100)
        ->and($invoice->total_amount)->toBeMinorUnits(12100);

    expectInvoiceAddsUp($invoice);
});

it('takes an overridden discount before the taxes', function () {
    $invoice = invoiceWith(item(100.00))->taxRate(21)->overrideTotals(totalDiscount: 5)->calculate();

    expect($invoice->hasDiscount())->toBeTrue()
        ->and($invoice->total_discount)->toBeMinorUnits(500)
        ->and($invoice->taxable_amount)->toBeMinorUnits(9500)
        ->and($invoice->total_taxes)->toBeMinorUnits(1995)
        ->and($invoice->total_amount)->toBeMinorUnits(11495);

    expectInvoiceAddsUp($invoice);
});

it('shares an overridden discount across item-taxed lines', function () {
    $first = item(100.00)->taxByPercent(21);
    $second = item(100.00)->taxByPercent(21);
    $invoice = invoiceWith($first, $second)->overrideTotals(totalDiscount: 10)->calculate();

    expect($first->discount_share)->toBeMinorUnits(500)
        ->and($second->discount_share)->toBeMinorUnits(500)
        ->and($invoice->total_taxes)->toBeMinorUnits(3990)
        ->and($invoice->total_amount)->toBeMinorUnits(22990);

    expectInvoiceAddsUp($invoice);
});

it('replaces the discount input with an overridden discount', function () {
    $invoice = invoiceWith(item(100.00))->discountByPercent(50)->overrideTotals(totalDiscount: 5)->calculate();

    expect($invoice->total_discount)->toBeMinorUnits(500)
        ->and($invoice->total_amount)->toBeMinorUnits(9500);

    expectInvoiceAddsUp($invoice);
});

it('accepts a discount input after an overridden discount', function () {
    $invoice = invoiceWith(item(100.00))->overrideTotals(totalDiscount: 5)->discountByPercent(50)->calculate();

    expect($invoice->total_discount)->toBeMinorUnits(500)
        ->and($invoice->total_amount)->toBeMinorUnits(9500);
});

it('rejects an overridden discount next to item discounts', function () {
    invoiceWith(item(100.00)->discount(1))->overrideTotals(totalDiscount: 5)->calculate();
})->throws(ConflictingAdjustmentException::class, 'Invoice: you must have discounts only on items or only on invoice.');

it('rebuilds the total from overridden taxes', function () {
    $invoice = invoiceWith(item(100.00))->taxRate(21)->overrideTotals(totalTaxes: 30)->calculate();

    expect($invoice->taxable_amount)->toBeMinorUnits(10000)
        ->and($invoice->total_taxes)->toBeMinorUnits(3000)
        ->and($invoice->total_amount)->toBeMinorUnits(13000);

    expectInvoiceAddsUp($invoice);
});

it('keeps an overridden total final', function () {
    $invoice = invoiceWith(item(100.00))->taxRate(21)->overrideTotals(totalAmount: 99)->calculate();

    expect($invoice->total_amount)->toBeMinorUnits(9900)
        ->and($invoice->total_taxes)->toBeMinorUnits(2100)
        ->and($invoice->taxable_amount)->toBeMinorUnits(10000);
});

it('keeps the total of the deprecated totalAmount alias final', function () {
    $invoice = invoiceWith(item(100.00))->taxRate(21)->totalAmount(99)->calculate();

    expect($invoice->getTotalsOverrides()['totalAmount'])->toBe(99.0)
        ->and($invoice->total_amount)->toBeMinorUnits(9900);
});

it('merges overrides from separate calls', function () {
    $invoice = invoiceWith(item(100.00))->taxRate(21)
        ->overrideTotals(totalDiscount: 5)
        ->overrideTotals(totalTaxes: 1)
        ->calculate();

    expect($invoice->getTotalsOverrides())->toBe([
        'taxableAmount' => null,
        'totalDiscount' => 5.0,
        'totalTaxes' => 1.0,
        'totalAmount' => null,
    ])
        ->and($invoice->total_discount)->toBeMinorUnits(500)
        ->and($invoice->taxable_amount)->toBeMinorUnits(9500)
        ->and($invoice->total_taxes)->toBeMinorUnits(100)
        ->and($invoice->total_amount)->toBeMinorUnits(9600);

    expectInvoiceAddsUp($invoice);
});

it('taxes an overridden taxable amount as net in tax-inclusive mode', function () {
    $invoice = invoiceWith(item(121.00))->pricesIncludeTax()->taxRate(21)
        ->overrideTotals(taxableAmount: 100)
        ->calculate();

    expect($invoice->taxable_amount)->toBeMinorUnits(10000)
        ->and($invoice->total_taxes)->toBeMinorUnits(2100)
        ->and($invoice->total_amount)->toBeMinorUnits(12100);

    expectInvoiceAddsUp($invoice);
});

it('gives the same results when calculated again with overrides', function () {
    $invoice = invoiceWith(item(100.00))->taxRate(21)->overrideTotals(taxableAmount: 100, totalDiscount: 5);

    $invoice->calculate();
    $invoice->calculate();

    expect($invoice->total_discount)->toBeMinorUnits(500)
        ->and($invoice->total_taxes)->toBeMinorUnits(2100)
        ->and($invoice->total_amount)->toBeMinorUnits(12100);
});

it('has a total amount when the total is overridden or calculated', function () {
    expect(invoiceWith(item(10.00))->hasTotalAmount())->toBeFalse()
        ->and(invoiceWith(item(10.00))->overrideTotals(totalAmount: 5)->hasTotalAmount())->toBeTrue()
        ->and(invoiceWith(item(10.00))->calculate()->hasTotalAmount())->toBeTrue();
});

it('keeps an overridden line total with its fixed tax', function () {
    $line = item(40.00)->subTotalPrice(50)->tax(5);
    $invoice = invoiceWith($line)->calculate();

    expect($line->getSubTotalOverride())->toBe(50.0)
        ->and($line->sub_total_price)->toBeMinorUnits(5000)
        ->and($line->tax)->toBeMinorUnits(500)
        ->and($invoice->total_taxes)->toBeMinorUnits(500)
        ->and($invoice->taxable_amount)->toBeMinorUnits(4500)
        ->and($invoice->total_amount)->toBeMinorUnits(5000);

    expectInvoiceAddsUp($invoice);
});

it('shows a fixed discount on an overridden line as given', function () {
    $line = item(40.00)->subTotalPrice(50)->discount(3);
    $invoice = invoiceWith($line)->calculate();

    expect($line->discount)->toBeMinorUnits(300)
        ->and($line->sub_total_price)->toBeMinorUnits(5000)
        ->and($invoice->total_amount)->toBeMinorUnits(5000);

    expectInvoiceAddsUp($invoice);
});

it('keeps an overridden line total in tax-inclusive mode', function () {
    $line = item(40.00)->subTotalPrice(50)->tax(5);
    $invoice = invoiceWith($line)->pricesIncludeTax()->calculate();

    expect($line->sub_total_price)->toBeMinorUnits(5000)
        ->and($line->tax)->toBeMinorUnits(500)
        ->and($invoice->total_amount)->toBeMinorUnits(5000);

    expectInvoiceAddsUp($invoice);
});

it('rejects a percentage on an overridden line', function (string $adjustment) {
    $line = item(40.00)->subTotalPrice(50)->{$adjustment}(21);

    invoiceWith($line)->calculate();
})->with(['taxByPercent', 'discountByPercent'])
    ->throws(ConflictingAdjustmentException::class, 'InvoiceItem "Item": percentage discount or tax cannot be used with subTotalPrice().');
