<?php

use Mc0de\Invoices\Exceptions\InvalidLogoException;
use Mc0de\Invoices\Invoice;

it('turns a logo file path into a data uri', function () {
    $invoice = Invoice::make()->logo(dirname(__DIR__, 2).'/public/sample-logo.png');

    expect($invoice->getLogo())->toStartWith('data:image/png;base64,');
});

it('returns an image data uri unchanged', function () {
    $invoice = Invoice::make()->logo('data:image/png;base64,AAAA');

    expect($invoice->getLogo())->toBe('data:image/png;base64,AAAA');
});

it('rejects a logo path that does not exist', function () {
    expect(fn () => Invoice::make()->logo('/no/such/logo.png')->getLogo())
        ->toThrow(InvalidLogoException::class, 'not found');
});

it('rejects a logo file that is not an image', function () {
    $directory = sys_get_temp_dir().'/invoice-logo-'.uniqid();
    mkdir($directory);
    $path = $directory.'/logo.txt';
    file_put_contents($path, 'just text');

    try {
        expect(fn () => Invoice::make()->logo($path)->getLogo())
            ->toThrow(InvalidLogoException::class, 'not an image');
    } finally {
        unlink($path);
        rmdir($directory);
    }
});

it('rejects a data uri that is not an image', function () {
    expect(fn () => Invoice::make()->logo('data:text/plain;base64,AA')->getLogo())
        ->toThrow(InvalidLogoException::class, 'not an image');
});

it('does not fetch remote logo urls', function (string $url) {
    expect(fn () => Invoice::make()->logo($url)->getLogo())
        ->toThrow(InvalidLogoException::class, 'not found');
})->with(['https://example.com/logo.png', 'http://example.com/logo.png']);
