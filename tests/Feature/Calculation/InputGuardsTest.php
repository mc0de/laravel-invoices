<?php

use Mc0de\Invoices\Exceptions\ConflictingAdjustmentException;
use Mc0de\Invoices\Invoice;

it('rejects negative adjustments and discount percentages above 100', function (Closure $build, ConflictingAdjustmentException $expected) {
    expect(fn () => $build()->calculate())
        ->toThrow(ConflictingAdjustmentException::class, $expected->getMessage());
})->with([
    'item fixed discount' => [fn () => invoiceWith(item(10)->discount(-1)), ConflictingAdjustmentException::negativeAdjustment('InvoiceItem', 'discount')],
    'item discount amount' => [fn () => invoiceWith(item(10)->discountAmount(-1)), ConflictingAdjustmentException::negativeAdjustment('InvoiceItem', 'discount')],
    'item discount percentage' => [fn () => invoiceWith(item(10)->discountByPercent(-5)), ConflictingAdjustmentException::negativeAdjustment('InvoiceItem', 'discount')],
    'item discount above 100%' => [fn () => invoiceWith(item(10)->discountByPercent(100.01)), ConflictingAdjustmentException::percentageOutOfRange('InvoiceItem', 100.01)],
    'item fixed tax' => [fn () => invoiceWith(item(10)->tax(-1)), ConflictingAdjustmentException::negativeAdjustment('InvoiceItem', 'tax')],
    'item tax amount' => [fn () => invoiceWith(item(10)->taxAmount(-1)), ConflictingAdjustmentException::negativeAdjustment('InvoiceItem', 'tax')],
    'item tax percentage' => [fn () => invoiceWith(item(10)->taxByPercent(-21)), ConflictingAdjustmentException::negativeAdjustment('InvoiceItem', 'tax')],
    'invoice fixed discount' => [fn () => invoiceWith(item(10))->totalDiscount(-1), ConflictingAdjustmentException::negativeAdjustment('Invoice', 'discount')],
    'invoice discount percentage' => [fn () => invoiceWith(item(10))->discountByPercent(-1), ConflictingAdjustmentException::negativeAdjustment('Invoice', 'discount')],
    'invoice discount above 100%' => [fn () => invoiceWith(item(10))->discountByPercent(101), ConflictingAdjustmentException::percentageOutOfRange('Invoice', 101)],
    'invoice fixed tax' => [fn () => invoiceWith(item(10))->totalTaxes(-1), ConflictingAdjustmentException::negativeAdjustment('Invoice', 'tax')],
    'invoice tax rate' => [fn () => invoiceWith(item(10))->taxRate(-21), ConflictingAdjustmentException::negativeAdjustment('Invoice', 'tax')],
    'shipping tax rate' => [fn () => invoiceWith(item(10))->shipping(5, -21), ConflictingAdjustmentException::negativeAdjustment('Invoice', 'shipping tax rate')],
]);

it('accepts tax percentages above 100', function () {
    $item = item(10)->taxByPercent(150);
    $invoice = invoiceWith($item)->calculate();

    expect($item->tax)->toBeMinorUnits(1500)
        ->and($invoice->total_amount)->toBeMinorUnits(2500);

    expectInvoiceAddsUp($invoice);
});

it('accepts a full discount', function (Invoice $invoice) {
    $invoice->calculate();

    expect($invoice->total_amount)->toBeMinorUnits(0);

    expectInvoiceAddsUp($invoice);
})->with([
    'item percentage' => [fn () => invoiceWith(item(10)->discountByPercent(100))],
    'item fixed' => [fn () => invoiceWith(item(10)->discount(10))],
    'credit item fixed' => [fn () => invoiceWith(item(-10)->discount(10))],
    'invoice fixed' => [fn () => invoiceWith(item(10))->totalDiscount(10)],
    'credit invoice fixed' => [fn () => invoiceWith(item(-10))->totalDiscount(10)],
]);

it('rejects an item discount larger than the item', function (float $price, bool $pricesIncludeTax) {
    expect(fn () => invoiceWith(item($price)->discount(10.01))->pricesIncludeTax($pricesIncludeTax)->calculate())
        ->toThrow(ConflictingAdjustmentException::class, ConflictingAdjustmentException::discountExceedsItem('Item')->getMessage());
})->with(['item' => 10.0, 'credit item' => -10.0])->with(['exclusive' => false, 'inclusive' => true]);

it('rejects an invoice discount larger than the items without item taxes', function (Invoice $invoice, bool $pricesIncludeTax) {
    expect(fn () => $invoice->pricesIncludeTax($pricesIncludeTax)->calculate())
        ->toThrow(ConflictingAdjustmentException::class, ConflictingAdjustmentException::discountExceedsItems()->getMessage());
})->with([
    'fixed' => [fn () => invoiceWith(item(10))->totalDiscount(10.01)],
    'fixed with an invoice tax' => [fn () => invoiceWith(item(10))->taxRate(21)->totalDiscount(10.01)],
    'credit fixed' => [fn () => invoiceWith(item(-10), item(0))->totalDiscount(10.01)],
    'mixed fixed' => [fn () => invoiceWith(item(10), item(-5))->totalDiscount(10.01)],
])->with(['exclusive' => false, 'inclusive' => true]);

it('rejects a tax-inclusive fixed tax larger than the gross item', function (float $price) {
    expect(fn () => invoiceWith(item($price)->tax(10.01))->pricesIncludeTax()->calculate())
        ->toThrow(ConflictingAdjustmentException::class, ConflictingAdjustmentException::taxExceedsItem('Item')->getMessage());
})->with(['item' => 10.0, 'credit item' => -10.0]);

it('rejects a tax-inclusive fixed invoice tax larger than the gross items', function (float $price) {
    expect(fn () => invoiceWith(item($price))->totalTaxes(10.01)->pricesIncludeTax()->calculate())
        ->toThrow(ConflictingAdjustmentException::class, ConflictingAdjustmentException::taxExceedsItems()->getMessage());
})->with(['items' => 10.0, 'credit items' => -10.0]);

it('accepts a tax-exclusive fixed tax larger than the net item', function () {
    $item = item(10)->tax(10.01);
    $invoice = invoiceWith($item)->calculate();

    expect($item->tax)->toBeMinorUnits(1001)
        ->and($invoice->total_amount)->toBeMinorUnits(2001);

    expectInvoiceAddsUp($invoice);
});
