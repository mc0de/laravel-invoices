<?php

use Mc0de\Invoices\Classes\InvoiceItem;
use Mc0de\Invoices\Classes\Party;
use Mc0de\Invoices\Classes\Seller;
use Mc0de\Invoices\Facades\Invoice as InvoiceFacade;

it('builds the seller as a party from config', function () {
    $seller = new Seller;

    expect($seller)->toBeInstanceOf(Party::class)
        ->and($seller->name)->toBe(config('invoices.seller.attributes.name'))
        ->and($seller->vat)->toBe(config('invoices.seller.attributes.vat'))
        ->and($seller->custom_fields)->toBe(config('invoices.seller.attributes.custom_fields'));
});

it('resolves a fresh invoice each time', function () {
    expect(app('invoice'))->not->toBe(app('invoice'));
});

it('does not leak state between resolved invoices', function () {
    app('invoice')->notes('x');

    expect(app('invoice')->notes)->not->toBe('x');
});

it('does not leak state between facade calls', function () {
    InvoiceFacade::notes('x');

    expect(InvoiceFacade::getFacadeRoot()->notes)->not->toBe('x');
});

it('creates items through the facade', function () {
    expect(InvoiceFacade::makeItem('a'))->toBeInstanceOf(InvoiceItem::class);
});

it('tolerates a config without seller attributes', function () {
    config()->set('invoices.seller', ['class' => Seller::class]);

    expect((new Seller)->custom_fields)->toBe([]);
});

it('reports a total amount only once calculated in automatic mode', function () {
    $invoice = invoiceWith(InvoiceItem::make('Desk')->pricePerUnit(10));

    expect($invoice->hasTotalAmount())->toBeFalse();

    $invoice->calculate();

    expect($invoice->hasTotalAmount())->toBeTrue();
});

it('reports a total amount once calculated in manual mode', function () {
    $invoice = invoiceWith(InvoiceItem::make('Desk')->pricePerUnit(10)->total(10))
        ->withoutCalculations()
        ->withTotals(discount: 0, taxableAmount: 10, taxes: 0, total: 10);

    $invoice->calculate();

    expect($invoice->hasTotalAmount())->toBeTrue();
});
