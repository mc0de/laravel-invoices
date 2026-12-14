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

it('creates items through the facade', function () {
    expect(InvoiceFacade::makeItem('a'))->toBeInstanceOf(InvoiceItem::class);
});
