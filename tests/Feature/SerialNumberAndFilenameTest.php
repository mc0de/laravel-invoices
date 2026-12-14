<?php

use Mc0de\Invoices\Invoice;

it('builds the default filename from the final series and sequence', function () {
    $invoice = Invoice::make()->sequence(7)->series('BIG');

    expect($invoice->getFilename())->toBe('invoice_BIG_00007.pdf')
        ->and($invoice->getSerialNumber())->toBe('BIG.00007');
});

it('keeps a custom filename whatever the setter order', function () {
    $invoice = Invoice::make()->filename('my-file')->sequence(7);

    expect($invoice->getFilename())->toBe('my-file.pdf');
});

it('pads the sequence when read, so padding order does not matter', function () {
    $invoice = Invoice::make()->sequence(7)->sequencePadding(2);

    expect($invoice->getSequence())->toBe('07')
        ->and($invoice->getSerialNumber())->toBe('AA.07');
});

it('uses the final name in the default filename', function () {
    $invoice = Invoice::make('Receipt')->name('Bill');

    expect($invoice->getFilename())->toBe('bill_AA_00001.pdf');
});

it('omits the name from the default filename when it is empty', function () {
    $invoice = Invoice::make('')->name('');

    expect($invoice->getFilename())->toBe('AA_00001.pdf');
});
