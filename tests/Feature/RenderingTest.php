<?php

use Mc0de\Invoices\Exceptions\InvalidInvoiceException;
use Mc0de\Invoices\Invoice;

it('renders the html without rendering the pdf first', function () {
    $invoice = invoiceWith(item(100), item(50));

    expect($invoice->toHtml()->render())->toContain($invoice->formatCurrency(150));
});

it('validates when rendering the html', function () {
    expect(fn () => Invoice::make()->toHtml())->toThrow(InvalidInvoiceException::class);
});

it('renders an invoice with an invalid UTF-8 note', function () {
    $invoice = invoiceWith(item(10))->notes("bad \xB1 byte");

    expect(strlen($invoice->render()->output))->toBeGreaterThan(5000)
        ->and($invoice->toHtml()->render())->toContain('Item');
});

it('reflects setters called after a render', function () {
    $invoice = invoiceWith(item(10))->notes('original');

    $first = $invoice->stream()->getContent();
    $invoice->notes('changed');

    expect($invoice->toHtml()->render())->toContain('changed')
        ->and($invoice->stream()->getContent())->not->toBe($first);
});

it('builds safe headers for quotes and non-ASCII names', function () {
    $invoice = invoiceWith(item(10));
    $invoice->name = 'Rēķins "x"';

    $inline = $invoice->stream()->headers->get('Content-Disposition');
    $attachment = $invoice->download()->headers->get('Content-Disposition');

    expect($inline)->toContain("filename*=utf-8''")
        ->and($inline)->toMatch('/filename="?[^";]*"?;/')
        ->and(explode('; filename*', $inline)[0])->not->toMatch('/".*"/')
        ->and($attachment)->toStartWith('attachment;');
});
