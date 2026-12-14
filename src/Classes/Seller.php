<?php

namespace Mc0de\Invoices\Classes;

/**
 * Class Seller
 */
class Seller extends Party
{
    /**
     * Seller constructor.
     */
    public function __construct()
    {
        parent::__construct(config('invoices.seller.attributes', []));
    }
}
