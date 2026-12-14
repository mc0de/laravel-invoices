<?php

it('backs tax out of item price', function () {
    $line = item(12.10)->taxByPercent(21);
    $invoice = invoiceWith($line)->pricesIncludeTax()->calculate();

    expect($invoice->arePricesTaxInclusive())->toBeTrue()
        ->and($line->tax)->toBeMinorUnits(210)
        ->and($line->sub_total_price)->toBeMinorUnits(1210)
        ->and($invoice->total_taxes)->toBeMinorUnits(210)
        ->and($invoice->taxable_amount)->toBeMinorUnits(1000)
        ->and($invoice->total_amount)->toBeMinorUnits(1210);

    expectInvoiceAddsUp($invoice);
});

it('backs tax out of items with mixed rates', function () {
    $invoice = invoiceWith(
        item(12.10)->taxByPercent(21),
        item(10.90)->taxByPercent(9),
    )->pricesIncludeTax()->calculate();

    expect($invoice->total_taxes)->toBeMinorUnits(300)
        ->and($invoice->total_amount)->toBeMinorUnits(2300);

    expectInvoiceAddsUp($invoice);
});

it('backs an invoice rate out of the gross items', function () {
    $invoice = invoiceWith(item(121.00))->pricesIncludeTax()->taxRate(21)->calculate();

    expect($invoice->total_taxes)->toBeMinorUnits(2100)
        ->and($invoice->taxable_amount)->toBeMinorUnits(10000)
        ->and($invoice->total_amount)->toBeMinorUnits(12100)
        ->and($invoice->tax_rate)->toBe(21.0);

    expectInvoiceAddsUp($invoice);
});

it('takes an item discount off the gross line', function () {
    $line = item(121.00)->discountByPercent(10)->taxByPercent(21);
    $invoice = invoiceWith($line)->pricesIncludeTax()->calculate();

    expect($line->discount)->toBeMinorUnits(1210)
        ->and($line->sub_total_price)->toBeMinorUnits(10890)
        ->and($line->tax)->toBeMinorUnits(1890)
        ->and($invoice->total_amount)->toBeMinorUnits(10890);

    expectInvoiceAddsUp($invoice);
});

it('keeps shipping tax inside gross shipping', function () {
    $invoice = invoiceWith(item(12.10)->taxByPercent(21))
        ->pricesIncludeTax()
        ->shipping(12.10, 21)
        ->calculate();

    expect($invoice->total_taxes)->toBeMinorUnits(420)
        ->and($invoice->total_amount)->toBeMinorUnits(2420)
        ->and($invoice->taxable_amount)->toBeMinorUnits(2000)
        ->and($invoice->shipping_amount)->toBe(12.10);

    expectInvoiceAddsUp($invoice, shippingTax: 2.10);
});

it('backs nothing out at a zero rate', function () {
    $line = item(9.99)->taxByPercent(0);
    $invoice = invoiceWith($line)->pricesIncludeTax()->calculate();

    expect($line->tax)->toBeMinorUnits(0)
        ->and($line->sub_total_price)->toBeMinorUnits(999)
        ->and($invoice->total_taxes)->toBeMinorUnits(0)
        ->and($invoice->total_amount)->toBeMinorUnits(999);

    expectInvoiceAddsUp($invoice);
});

it('totals exactly what was entered', function () {
    $invoice = invoiceWith(item(9.99, 3)->taxByPercent(21))->pricesIncludeTax()->calculate();

    expect($invoice->total_amount)->toBeMinorUnits(2997);

    expectInvoiceAddsUp($invoice);
});

it('can switch tax-inclusive pricing off again', function () {
    $invoice = invoiceWith(item(10.00)->taxByPercent(21))
        ->pricesIncludeTax()
        ->pricesIncludeTax(false)
        ->calculate();

    expect($invoice->arePricesTaxInclusive())->toBeFalse()
        ->and($invoice->total_amount)->toBeMinorUnits(1210);

    expectInvoiceAddsUp($invoice);
});
