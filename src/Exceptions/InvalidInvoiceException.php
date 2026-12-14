<?php

namespace Mc0de\Invoices\Exceptions;

final class InvalidInvoiceException extends InvoiceException
{
    public static function missingBuyer(): self
    {
        return new self('Buyer not defined.');
    }

    public static function missingSeller(): self
    {
        return new self('Seller not defined.');
    }

    public static function missingItems(): self
    {
        return new self('No items to invoice defined.');
    }

    public static function missingItemTitle(): self
    {
        return new self('InvoiceItem: title not defined.');
    }

    public static function missingItemPrice(string $title): self
    {
        return new self("InvoiceItem: price_per_unit not defined for \"{$title}\".");
    }

    public static function missingItemTotal(string $title): self
    {
        return new self("InvoiceItem: total not defined for \"{$title}\".");
    }

    public static function missingTotal(): self
    {
        return new self('Invoice: total not defined.');
    }

    /**
     * @param  string  $figure  The first figure that does not match, such as 'total' or 'taxes'.
     */
    public static function totalsDoNotAddUp(string $figure, float $expected, float $actual): self
    {
        return new self("Invoice totals do not add up: {$figure} is {$actual}, expected {$expected}.");
    }
}
