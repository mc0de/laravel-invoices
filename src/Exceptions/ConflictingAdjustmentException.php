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

    public static function percentageOnOverriddenLine(string $title): self
    {
        return new self("InvoiceItem \"{$title}\": percentage discount or tax cannot be used with subTotalPrice().");
    }
}
