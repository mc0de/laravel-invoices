<?php

use Mc0de\Invoices\Exceptions\ConflictingAdjustmentException;
use Mc0de\Invoices\Invoice;

it('takes a percentage invoice discount off the magnitude of a credit note with item taxes', function (float $price, bool $pricesIncludeTax, int $discount) {
    $item = item($price)->taxByPercent(21);
    $invoice = invoiceWith($item)->pricesIncludeTax($pricesIncludeTax)->discountByPercent(10)->calculate();

    expect($item->discount_share)->toBeMinorUnits(-$discount)
        ->and($item->tax)->toBeMinorUnits(-1890)
        ->and($invoice->total_discount)->toBeMinorUnits(-$discount)
        ->and($invoice->taxable_amount)->toBeMinorUnits(-9000)
        ->and($invoice->total_taxes)->toBeMinorUnits(-1890)
        ->and($invoice->total_amount)->toBeMinorUnits(-10890);

    expectInvoiceAddsUp($invoice);
})->with([
    'exclusive' => [-100.0, false, 1000],
    'inclusive' => [-121.0, true, 1210],
]);

it('takes a fixed invoice discount off the magnitude of a credit note with item taxes', function () {
    $item = item(-100)->taxByPercent(21);
    $invoice = invoiceWith($item)->totalDiscount(10)->calculate();

    expect($item->discount_share)->toBeMinorUnits(-1000)
        ->and($item->tax)->toBeMinorUnits(-1890)
        ->and($invoice->total_discount)->toBeMinorUnits(-1000)
        ->and($invoice->taxable_amount)->toBeMinorUnits(-9000)
        ->and($invoice->total_taxes)->toBeMinorUnits(-1890)
        ->and($invoice->total_amount)->toBeMinorUnits(-10890);

    expectInvoiceAddsUp($invoice);
});

it('takes a fixed gross invoice discount off the magnitude of a tax-inclusive credit note', function () {
    $item = item(-121)->taxByPercent(21);
    $invoice = invoiceWith($item)->pricesIncludeTax()->totalDiscount(12.10)->calculate();

    expect($item->discount_share)->toBeMinorUnits(-1210)
        ->and($item->tax)->toBeMinorUnits(-1890)
        ->and($item->sub_total_price)->toBeMinorUnits(-12100)
        ->and($invoice->total_discount)->toBeMinorUnits(-1210)
        ->and($invoice->taxable_amount)->toBeMinorUnits(-9000)
        ->and($invoice->total_amount)->toBeMinorUnits(-10890);

    expectInvoiceAddsUp($invoice);
});

it('shares an invoice discount over credit items in proportion to their magnitudes', function (bool $pricesIncludeTax) {
    $first = item(-10)->taxByPercent(21);
    $second = item(-10)->taxByPercent(21);
    $third = item(-10)->taxByPercent(21);
    $invoice = invoiceWith($first, $second, $third)->pricesIncludeTax($pricesIncludeTax)->totalDiscount(1)->calculate();

    expect($first->discount_share)->toBeMinorUnits(-34)
        ->and($second->discount_share)->toBeMinorUnits(-33)
        ->and($third->discount_share)->toBeMinorUnits(-33)
        ->and($invoice->total_discount)->toBeMinorUnits(-100);

    expectInvoiceAddsUp($invoice);
})->with(['exclusive' => false, 'inclusive' => true]);

it('takes an invoice discount off the magnitude of a credit note without item taxes', function (Closure $discount, bool $pricesIncludeTax) {
    $invoice = $discount(invoiceWith(item(-100))->pricesIncludeTax($pricesIncludeTax))->calculate();

    expect($invoice->total_discount)->toBeMinorUnits(-1000)
        ->and($invoice->total_amount)->toBeMinorUnits(-9000);

    expectInvoiceAddsUp($invoice);
})->with([
    'percentage' => fn (Invoice $invoice) => $invoice->discountByPercent(10),
    'fixed' => fn (Invoice $invoice) => $invoice->totalDiscount(10),
])->with(['exclusive' => false, 'inclusive' => true]);

it('taxes a discounted credit note at the invoice rate', function () {
    $invoice = invoiceWith(item(-100))->totalDiscount(10)->taxRate(21)->calculate();

    expect($invoice->total_discount)->toBeMinorUnits(-1000)
        ->and($invoice->taxable_amount)->toBeMinorUnits(-9000)
        ->and($invoice->total_taxes)->toBeMinorUnits(-1890)
        ->and($invoice->total_amount)->toBeMinorUnits(-10890);

    expectInvoiceAddsUp($invoice);
});

it('applies a fixed invoice tax with the sign of a credit note', function (bool $pricesIncludeTax) {
    $invoice = invoiceWith(item(-121))->pricesIncludeTax($pricesIncludeTax)->totalTaxes(21)->calculate();

    expect($invoice->total_taxes)->toBeMinorUnits(-2100);

    expectInvoiceAddsUp($invoice);
})->with(['exclusive' => false, 'inclusive' => true]);

it('applies fixed item adjustments with the sign of a credit item', function () {
    $item = item(-100)->discount(10)->tax(21);
    $invoice = invoiceWith($item)->calculate();

    expect($item->discount)->toBeMinorUnits(-1000)
        ->and($item->tax)->toBeMinorUnits(-2100)
        ->and($item->sub_total_price)->toBeMinorUnits(-11100)
        ->and($invoice->total_discount)->toBeMinorUnits(-1000)
        ->and($invoice->taxable_amount)->toBeMinorUnits(-9000)
        ->and($invoice->total_taxes)->toBeMinorUnits(-2100)
        ->and($invoice->total_amount)->toBeMinorUnits(-11100);

    expectInvoiceAddsUp($invoice);
});

it('applies fixed gross item adjustments with the sign of a tax-inclusive credit item', function () {
    $item = item(-121)->discount(12.10)->tax(18.90);
    $invoice = invoiceWith($item)->pricesIncludeTax()->calculate();

    expect($item->discount)->toBeMinorUnits(-1210)
        ->and($item->tax)->toBeMinorUnits(-1890)
        ->and($item->sub_total_price)->toBeMinorUnits(-10890)
        ->and($invoice->taxable_amount)->toBeMinorUnits(-9000)
        ->and($invoice->total_amount)->toBeMinorUnits(-10890);

    expectInvoiceAddsUp($invoice);
});

it('takes a percentage item discount off the magnitude of a credit item', function (bool $pricesIncludeTax) {
    $item = item(-100)->discountByPercent(10)->taxByPercent(21);
    $invoice = invoiceWith($item)->pricesIncludeTax($pricesIncludeTax)->calculate();

    expect($item->discount)->toBeMinorUnits(-1000);

    expectInvoiceAddsUp($invoice);
})->with(['exclusive' => false, 'inclusive' => true]);

it('shares an invoice discount across the credit items when mixed items net to a credit', function (bool $byPercent) {
    $sale = item(10)->taxByPercent(21);
    $return = item(-100)->taxByPercent(21);
    $invoice = invoiceWith($sale, $return);
    $byPercent ? $invoice->discountByPercent(10) : $invoice->totalDiscount(9);
    $invoice->calculate();

    expect($sale->discount_share)->toBeMinorUnits(0)
        ->and($sale->tax)->toBeMinorUnits(210)
        ->and($return->discount_share)->toBeMinorUnits(-900)
        ->and($return->tax)->toBeMinorUnits(-1911)
        ->and($invoice->total_discount)->toBeMinorUnits(-900)
        ->and($invoice->taxable_amount)->toBeMinorUnits(-8100)
        ->and($invoice->total_taxes)->toBeMinorUnits(-1701)
        ->and($invoice->total_amount)->toBeMinorUnits(-9801);

    expectInvoiceAddsUp($invoice);
})->with(['percentage' => true, 'fixed' => false]);

it('shares an invoice discount across the credit items of a tax-inclusive mixed credit', function () {
    $sale = item(12.10)->taxByPercent(21);
    $return = item(-121)->taxByPercent(21);
    $invoice = invoiceWith($sale, $return)->pricesIncludeTax()->discountByPercent(10)->calculate();

    expect($sale->tax)->toBeMinorUnits(210)
        ->and($return->discount_share)->toBeMinorUnits(-1089)
        ->and($return->tax)->toBeMinorUnits(-1911)
        ->and($invoice->total_discount)->toBeMinorUnits(-1089)
        ->and($invoice->taxable_amount)->toBeMinorUnits(-8100)
        ->and($invoice->total_taxes)->toBeMinorUnits(-1701)
        ->and($invoice->total_amount)->toBeMinorUnits(-9801);

    expectInvoiceAddsUp($invoice);
});

it('shares an invoice discount across the sold items when mixed items net to a sale', function () {
    $sale = item(100)->taxByPercent(21);
    $return = item(-10)->taxByPercent(21);
    $invoice = invoiceWith($sale, $return)->discountByPercent(10)->calculate();

    expect($sale->discount_share)->toBeMinorUnits(900)
        ->and($sale->tax)->toBeMinorUnits(1911)
        ->and($return->discount_share)->toBeMinorUnits(0)
        ->and($return->tax)->toBeMinorUnits(-210)
        ->and($invoice->total_discount)->toBeMinorUnits(900)
        ->and($invoice->taxable_amount)->toBeMinorUnits(8100)
        ->and($invoice->total_taxes)->toBeMinorUnits(1701)
        ->and($invoice->total_amount)->toBeMinorUnits(9801);

    expectInvoiceAddsUp($invoice);
});

it('rejects an invoice discount larger than the net of mixed items', function () {
    $invoice = invoiceWith(item(10)->taxByPercent(21), item(-100)->taxByPercent(21))->totalDiscount(91);

    expect(fn () => $invoice->calculate())->toThrow(ConflictingAdjustmentException::class);
});
