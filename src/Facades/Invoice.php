<?php

namespace Mc0de\Invoices\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * Class Invoice
 */
class Invoice extends Facade
{
    /**
     * Resolve a fresh invoice on every facade call, so no state leaks between calls.
     *
     * @var bool
     */
    protected static $cached = false;

    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return 'invoice';
    }
}
