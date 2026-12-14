<?php

it('leaves untaxed shipping out of the tax', function () {
    $invoice = invoiceWith(item(100.00)->taxByPercent(21))->shipping(5)->calculate();

    expect($invoice->total_taxes)->toBeMinorUnits(2100)
        ->and($invoice->total_amount)->toBeMinorUnits(12600)
        ->and($invoice->taxable_amount)->toBeMinorUnits(10500)
        ->and($invoice->shipping_amount)->toBe(5.0);

    expectInvoiceAddsUp($invoice);
});

it('taxes shipping at its own rate', function () {
    $invoice = invoiceWith(item(100.00))->taxRate(21)->shipping(10, 21)->calculate();

    expect($invoice->total_taxes)->toBeMinorUnits(2310)
        ->and($invoice->total_amount)->toBeMinorUnits(13310)
        ->and($invoice->taxable_amount)->toBeMinorUnits(11000)
        ->and($invoice->tax_rate)->toBe(21.0);

    expectInvoiceAddsUp($invoice, shippingTax: 2.10);
});

it('keeps a different shipping rate apart from the invoice rate', function () {
    $invoice = invoiceWith(item(100.00)->taxByPercent(21))->shipping(10, 9)->calculate();

    expect($invoice->total_taxes)->toBeMinorUnits(2190)
        ->and($invoice->total_amount)->toBeMinorUnits(13190)
        ->and($invoice->tax_rate)->toBeNull();

    expectInvoiceAddsUp($invoice, shippingTax: 0.90);
});

it('shows the tax row for shipping-only tax', function () {
    $invoice = invoiceWith(item(50.00))->shipping(10, 21)->calculate();

    expect($invoice->hasItemOrInvoiceTax())->toBeTrue()
        ->and($invoice->total_taxes)->toBeMinorUnits(210)
        ->and($invoice->total_amount)->toBeMinorUnits(6210)
        ->and($invoice->taxable_amount)->toBeMinorUnits(6000);

    expectInvoiceAddsUp($invoice, shippingTax: 2.10);
});

it('fills the taxable amount whenever item taxes exist', function () {
    $invoice = invoiceWith(item(10.00)->taxByPercent(21))->calculate();

    expect($invoice->taxable_amount)->toBeMinorUnits(1000);

    expectInvoiceAddsUp($invoice);
});

it('has no taxable amount or taxes without any tax', function () {
    $invoice = invoiceWith(item(10.00))->shipping(5)->calculate();

    expect($invoice->hasItemOrInvoiceTax())->toBeFalse()
        ->and($invoice->taxable_amount)->toBeNull()
        ->and($invoice->total_taxes)->toBeNull()
        ->and($invoice->total_amount)->toBeMinorUnits(1500);

    expectInvoiceAddsUp($invoice);
});

it('counts a zero shipping rate as given', function () {
    $invoice = invoiceWith(item(10.00))->shipping(5, 0)->calculate();

    expect($invoice->hasItemOrInvoiceTax())->toBeTrue()
        ->and($invoice->total_taxes)->toBeMinorUnits(0)
        ->and($invoice->taxable_amount)->toBeMinorUnits(1500);
});

it('gives the same result when calculated twice', function () {
    $invoice = invoiceWith(item(100.00))->taxRate(21)->shipping(10, 21);

    $invoice->calculate();
    $invoice->calculate();

    expect($invoice->total_amount)->toBeMinorUnits(13310);
});
