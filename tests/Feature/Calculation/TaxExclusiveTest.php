<?php

use Mc0de\Invoices\Exceptions\ConflictingAdjustmentException;
use Mc0de\Invoices\Exceptions\InvalidInvoiceException;
use Mc0de\Invoices\Invoice;

it('adds an item rate on top of the price', function () {
    $item = item(10.00)->taxByPercent(21);
    $invoice = invoiceWith($item)->calculate();

    expect($item->tax)->toBeMinorUnits(210)
        ->and($item->sub_total_price)->toBeMinorUnits(1210)
        ->and($invoice->total_taxes)->toBeMinorUnits(210)
        ->and($invoice->total_amount)->toBeMinorUnits(1210)
        ->and($invoice->taxable_amount)->toBeMinorUnits(1000)
        ->and($invoice->tax_rate)->toBeNull();

    expectInvoiceAddsUp($invoice);
});

it('applies an invoice rate after the invoice discount', function () {
    $invoice = invoiceWith(item(100.00))->discountByPercent(10)->taxRate(21)->calculate();

    expect($invoice->total_discount)->toBeMinorUnits(1000)
        ->and($invoice->taxable_amount)->toBeMinorUnits(9000)
        ->and($invoice->tax_rate)->toBe(21.0)
        ->and($invoice->total_taxes)->toBeMinorUnits(1890)
        ->and($invoice->total_amount)->toBeMinorUnits(10890);

    expectInvoiceAddsUp($invoice);
});

it('adds a fixed invoice tax', function () {
    $invoice = invoiceWith(item(50.00))->totalTaxes(5)->calculate();

    expect($invoice->taxable_amount)->toBeMinorUnits(5000)
        ->and($invoice->tax_rate)->toBeNull()
        ->and($invoice->total_taxes)->toBeMinorUnits(500)
        ->and($invoice->total_amount)->toBeMinorUnits(5500);

    expectInvoiceAddsUp($invoice);
});

it('takes percentage and fixed item discounts off their items', function () {
    $byPercent = item(20.00)->discountByPercent(15);
    $fixed = item(10.00)->discount(2.5);
    $invoice = invoiceWith($byPercent, $fixed)->calculate();

    expect($byPercent->discount)->toBeMinorUnits(300)
        ->and($byPercent->sub_total_price)->toBeMinorUnits(1700)
        ->and($fixed->discount)->toBeMinorUnits(250)
        ->and($fixed->sub_total_price)->toBeMinorUnits(750)
        ->and($invoice->hasItemDiscount)->toBeTrue()
        ->and($invoice->total_discount)->toBeMinorUnits(550)
        ->and($invoice->total_amount)->toBeMinorUnits(2450);

    expectInvoiceAddsUp($invoice);
});

it('adds untaxed shipping to the total', function () {
    $invoice = invoiceWith(item(10.00)->taxByPercent(21))->shipping(1.99)->calculate();

    expect($invoice->total_amount)->toBeMinorUnits(1409);

    expectInvoiceAddsUp($invoice);
});

it('has no float noise in totals', function () {
    $invoice = invoiceWith(item(0.10), item(0.10), item(0.10))->calculate();

    expect($invoice->total_amount)->toBe(0.3);

    expectInvoiceAddsUp($invoice);
});

it('calculates a zero-decimal currency', function () {
    $invoice = invoiceWith(item(1500, 3)->taxByPercent(10))->currencyDecimals(0)->calculate();

    expect($invoice->total_taxes)->toBeMinorUnits(450, 0)
        ->and($invoice->total_amount)->toBeMinorUnits(4950, 0)
        ->and($invoice->total_amount)->toBe(4950.0);

    expectInvoiceAddsUp($invoice);
});

it('calculates a three-decimal currency', function () {
    $item = item(1.234)->taxByPercent(5);
    $invoice = invoiceWith($item)->currencyDecimals(3)->calculate();

    expect($item->tax)->toBeMinorUnits(62, 3)
        ->and($item->tax)->toBe(0.062)
        ->and($invoice->total_amount)->toBeMinorUnits(1296, 3);

    expectInvoiceAddsUp($invoice);
});

it('rounds a fractional quantity once per item', function () {
    $item = item(9.99, 0.333);
    $invoice = invoiceWith($item)->calculate();

    expect($item->sub_total_price)->toBeMinorUnits(333)
        ->and($invoice->total_amount)->toBeMinorUnits(333);

    expectInvoiceAddsUp($invoice);
});

it('rounds an exact half-cent item away from zero', function (float $price, float $quantity, int $subTotal) {
    $item = item($price, $quantity);
    $invoice = invoiceWith($item)->calculate();

    expect($item->sub_total_price)->toBeMinorUnits($subTotal)
        ->and($invoice->total_amount)->toBeMinorUnits($subTotal);

    expectInvoiceAddsUp($invoice);
})->with([
    '0.10 x 1.15' => [0.10, 1.15, 12],
    '0.90 x 0.35' => [0.90, 0.35, 32],
]);

it('gives the same result when calculated again and rendered', function () {
    $item = item(10.00)->taxByPercent(21);
    $invoice = invoiceWith($item)->calculate()->calculate()->render();

    expect($item->tax)->toBeMinorUnits(210)
        ->and($item->sub_total_price)->toBeMinorUnits(1210)
        ->and($invoice->total_taxes)->toBeMinorUnits(210)
        ->and($invoice->total_amount)->toBeMinorUnits(1210)
        ->and($invoice->table_columns)->toBe(5)
        ->and($invoice->output)->toStartWith('%PDF');

    expectInvoiceAddsUp($invoice);
});

it('does not apply the invoice discount twice', function () {
    $invoice = invoiceWith(item(10.00))->totalDiscount(2)->calculate()->calculate();

    expect($invoice->total_discount)->toBeMinorUnits(200)
        ->and($invoice->total_amount)->toBeMinorUnits(800);

    expectInvoiceAddsUp($invoice);
});

it('counts one column per optional item field', function () {
    $invoice = invoiceWith(item(10.00)->units('h')->discount(1)->tax(1))->calculate();

    expect($invoice->hasItemUnits)->toBeTrue()
        ->and($invoice->hasItemDiscount)->toBeTrue()
        ->and($invoice->hasItemTax)->toBeTrue()
        ->and($invoice->table_columns)->toBe(Invoice::TABLE_COLUMNS + 3);

    expectInvoiceAddsUp($invoice);
});

it('counts a zero-rated item as tax', function () {
    $item = item(10.00)->taxByPercent(0);
    $invoice = invoiceWith($item)->calculate();

    expect($item->hasTax())->toBeTrue()
        ->and($item->tax)->toBeMinorUnits(0)
        ->and($invoice->hasItemTax)->toBeTrue()
        ->and($invoice->hasItemOrInvoiceTax())->toBeTrue()
        ->and($invoice->total_taxes)->toBeMinorUnits(0)
        ->and($invoice->table_columns)->toBe(5);

    expectInvoiceAddsUp($invoice);
});

it('rejects a zero-rated item next to an invoice rate', function () {
    invoiceWith(item(10.00)->taxByPercent(0))->taxRate(21)->calculate();
})->throws(ConflictingAdjustmentException::class);

it('rejects tax on items and on the invoice', function () {
    invoiceWith(item(10.00)->tax(1))->totalTaxes(2)->calculate();
})->throws(ConflictingAdjustmentException::class);

it('rejects discounts on items and on the invoice', function () {
    invoiceWith(item(10.00)->discount(1))->totalDiscount(2)->calculate();
})->throws(ConflictingAdjustmentException::class);

it('rejects an item tax set twice', function () {
    item(10.00)->taxByPercent(21)->tax(1);
})->throws(ConflictingAdjustmentException::class);

it('rejects an invoice tax set twice', function () {
    invoiceWith(item(10.00))->taxRate(21)->totalTaxes(1);
})->throws(ConflictingAdjustmentException::class);

it('rejects an item discount set twice', function () {
    item(10.00)->discountByPercent(10)->discount(1);
})->throws(ConflictingAdjustmentException::class);

it('rejects an invoice discount set twice', function () {
    invoiceWith(item(10.00))->discountByPercent(10)->totalDiscount(1);
})->throws(ConflictingAdjustmentException::class);

it('rejects an invoice without a buyer', function () {
    Invoice::make()->addItem(item(10.00))->validate();
})->throws(InvalidInvoiceException::class);

it('rejects an invoice without items', function () {
    invoiceWith()->validate();
})->throws(InvalidInvoiceException::class);

it('rejects an item without a price', function () {
    invoiceWith(Invoice::makeItem('Item'))->validate();
})->throws(InvalidInvoiceException::class);

it('validates before calculating', function (Invoice $invoice) {
    expect(fn () => $invoice->calculate())
        ->toThrow(InvalidInvoiceException::class, InvalidInvoiceException::missingItemPrice('Item')->getMessage());
})->with([
    'automatic' => [fn () => invoiceWith(Invoice::makeItem('Item'))],
    'manual' => [fn () => invoiceWith(Invoice::makeItem('Item')->total(10))->withoutCalculations()->withTotals(total: 10)],
]);
