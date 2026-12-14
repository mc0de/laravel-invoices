<?php

namespace Mc0de\Invoices\Exceptions;

final class ConflictingAdjustmentException extends InvoiceException
{
    public static function taxOnItemsAndInvoice(): self
    {
        return new self('Invoice: you must have taxes only on items or only on invoice.');
    }

    public static function discountOnItemsAndInvoice(): self
    {
        return new self('Invoice: you must have discounts only on items or only on invoice.');
    }

    /**
     * @param  string  $owner  Either 'Invoice' or 'InvoiceItem'.
     */
    public static function taxSetTwice(string $owner): self
    {
        return new self("{$owner}: unable to set tax twice.");
    }

    /**
     * @param  string  $owner  Either 'Invoice' or 'InvoiceItem'.
     */
    public static function discountSetTwice(string $owner): self
    {
        return new self("{$owner}: unable to set discount twice.");
    }

    public static function discountExceedsItems(): self
    {
        return new self('Invoice: discount is larger than the items total.');
    }

    /**
     * @param  string  $input  The calculation input given to an invoice without calculations.
     */
    public static function calculationInputInManualMode(string $input): self
    {
        return new self("Invoice: {$input} cannot be used without calculations.");
    }

    /**
     * @param  string  $input  The manual figure given to a calculated invoice.
     */
    public static function manualFigureInAutomaticMode(string $input): self
    {
        return new self("Invoice: {$input} can only be used without calculations.");
    }
}
