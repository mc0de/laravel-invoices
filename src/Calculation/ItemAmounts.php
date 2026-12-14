<?php

namespace Mc0de\Invoices\Calculation;

/**
 * An item in minor units, before any tax is added (gross in tax-inclusive mode).
 */
final readonly class ItemAmounts
{
    /**
     * @param  int  $amount  Item total after the item discount.
     * @param  int  $discount  Item discount taken off the item.
     */
    public function __construct(
        public int $amount,
        public int $discount,
    ) {}
}
