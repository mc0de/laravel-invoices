<?php

namespace Mc0de\Invoices\Calculation;

/**
 * An item line in minor units, before any tax is added (gross in tax-inclusive mode).
 */
final readonly class LineAmount
{
    /**
     * @param  int  $amount  Line total after the item discount.
     * @param  int  $discount  Item discount taken off the line.
     */
    public function __construct(
        public int $amount,
        public int $discount,
    ) {}
}
