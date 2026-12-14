<?php

namespace Mc0de\Invoices\Exceptions;

final class InvalidLogoException extends InvoiceException
{
    public static function notFound(string $path): self
    {
        return new self("Invoice logo not found: {$path}");
    }

    public static function notAnImage(string $path): self
    {
        return new self("Invoice logo is not an image: {$path}");
    }
}
