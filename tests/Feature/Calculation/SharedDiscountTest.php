<?php

use Mc0de\Invoices\Exceptions\ConflictingAdjustmentException;

it('shares the remainder cents of an invoice discount', function (bool $pricesIncludeTax) {
    $first = item(10.00)->taxByPercent(21);
    $second = item(10.00)->taxByPercent(21);
    $third = item(10.00)->taxByPercent(21);
    $invoice = invoiceWith($first, $second, $third)
        ->pricesIncludeTax($pricesIncludeTax)
        ->totalDiscount(1)
        ->calculate();

    expect($first->discount_share)->toBeMinorUnits(34)
        ->and($second->discount_share)->toBeMinorUnits(33)
        ->and($third->discount_share)->toBeMinorUnits(33)
        ->and($invoice->total_discount)->toBeMinorUnits(100);

    expectInvoiceAddsUp($invoice);
})->with(['exclusive' => false, 'inclusive' => true]);

it('reduces the tax of each item by its share at mixed rates', function () {
    $standard = item(100.00)->taxByPercent(21);
    $reduced = item(100.00)->taxByPercent(9);
    $invoice = invoiceWith($standard, $reduced)->discountByPercent(10)->calculate();

    expect($standard->discount_share)->toBeMinorUnits(1000)
        ->and($standard->tax)->toBeMinorUnits(1890)
        ->and($reduced->discount_share)->toBeMinorUnits(1000)
        ->and($reduced->tax)->toBeMinorUnits(810)
        ->and($invoice->total_discount)->toBeMinorUnits(2000)
        ->and($invoice->total_taxes)->toBeMinorUnits(2700)
        ->and($invoice->total_amount)->toBeMinorUnits(20700);

    expectInvoiceAddsUp($invoice);
});

it('takes a gross voucher off the tax-inclusive items', function () {
    $item = item(121.00)->taxByPercent(21);
    $invoice = invoiceWith($item)->pricesIncludeTax()->totalDiscount(12.10)->calculate();

    expect($item->discount_share)->toBeMinorUnits(1210)
        ->and($item->tax)->toBeMinorUnits(1890)
        ->and($item->sub_total_price)->toBeMinorUnits(12100)
        ->and($invoice->total_discount)->toBeMinorUnits(1210)
        ->and($invoice->total_taxes)->toBeMinorUnits(1890)
        ->and($invoice->taxable_amount)->toBeMinorUnits(9000)
        ->and($invoice->total_amount)->toBeMinorUnits(10890);

    expectInvoiceAddsUp($invoice);
});

it('gives a zero-price item no share next to a zero-rated item', function (bool $pricesIncludeTax) {
    $zeroRated = item(10.00)->taxByPercent(0);
    $free = item(0.00)->taxByPercent(21);
    $standard = item(10.00)->taxByPercent(21);
    $invoice = invoiceWith($zeroRated, $free, $standard)
        ->pricesIncludeTax($pricesIncludeTax)
        ->totalDiscount(2)
        ->calculate();

    expect($zeroRated->discount_share)->toBeMinorUnits(100)
        ->and($zeroRated->tax)->toBeMinorUnits(0)
        ->and($free->discount_share)->toBeMinorUnits(0)
        ->and($free->tax)->toBeMinorUnits(0)
        ->and($standard->discount_share)->toBeMinorUnits(100);

    expectInvoiceAddsUp($invoice);
})->with(['exclusive' => false, 'inclusive' => true]);

it('leaves no tax after a full discount', function (bool $pricesIncludeTax) {
    $standard = item(10.00)->taxByPercent(21);
    $reduced = item(5.00)->taxByPercent(9);
    $invoice = invoiceWith($standard, $reduced)
        ->pricesIncludeTax($pricesIncludeTax)
        ->discountByPercent(100)
        ->calculate();

    expect($standard->tax)->toBeMinorUnits(0)
        ->and($reduced->tax)->toBeMinorUnits(0)
        ->and($invoice->total_discount)->toBeMinorUnits(1500)
        ->and($invoice->total_taxes)->toBeMinorUnits(0)
        ->and($invoice->total_amount)->toBeMinorUnits(0);

    expectInvoiceAddsUp($invoice);
})->with(['exclusive' => false, 'inclusive' => true]);

it('rejects a shared discount larger than the items', function (bool $pricesIncludeTax) {
    invoiceWith(item(10.00)->taxByPercent(21))
        ->pricesIncludeTax($pricesIncludeTax)
        ->totalDiscount(10.01)
        ->calculate();
})->with(['exclusive' => false, 'inclusive' => true])->throws(ConflictingAdjustmentException::class);

it('keeps the item discount column hidden for a shared discount', function (bool $pricesIncludeTax) {
    $item = item(10.00)->taxByPercent(21);
    $invoice = invoiceWith($item)
        ->pricesIncludeTax($pricesIncludeTax)
        ->totalDiscount(1)
        ->calculate();

    expect($invoice->hasItemDiscount)->toBeFalse()
        ->and($item->discount)->toBeMinorUnits(0)
        ->and($item->discount_share)->toBeMinorUnits(100)
        ->and($invoice->table_columns)->toBe(5);

    expectInvoiceAddsUp($invoice);
})->with(['exclusive' => false, 'inclusive' => true]);
