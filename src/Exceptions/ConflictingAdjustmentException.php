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

    public static function discountExceedsItem(string $title): self
    {
        return new self("InvoiceItem: discount is larger than the item total for \"{$title}\".");
    }

    /**
     * A fixed tax in tax-inclusive mode is part of the gross items total, so it cannot be larger.
     */
    public static function taxExceedsItems(): self
    {
        return new self('Invoice: tax is larger than the items total.');
    }

    /**
     * A fixed tax in tax-inclusive mode is part of the gross item total, so it cannot be larger.
     */
    public static function taxExceedsItem(string $title): self
    {
        return new self("InvoiceItem: tax is larger than the item total for \"{$title}\".");
    }

    /**
     * @param  string  $owner  Either 'Invoice' or 'InvoiceItem'.
     * @param  string  $input  The adjustment, such as 'discount', 'tax' or 'shipping tax rate'.
     */
    public static function negativeAdjustment(string $owner, string $input): self
    {
        return new self("{$owner}: {$input} cannot be negative.");
    }

    /**
     * @param  string  $owner  Either 'Invoice' or 'InvoiceItem'.
     */
    public static function percentageOutOfRange(string $owner, float $percentage): self
    {
        return new self("{$owner}: discount percentage must be between 0 and 100, {$percentage} given.");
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
