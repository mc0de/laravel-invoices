<?php

namespace Mc0de\Invoices\Calculation;

use Mc0de\Invoices\Classes\InvoiceItem;
use Mc0de\Invoices\Support\Money;

/**
 * Calculates the amounts of a single item line in minor units.
 */
final class LineCalculator
{
    public function __construct(
        private int $decimals,
        private bool $pricesIncludeTax,
    ) {}

    /**
     * The line total after the item discount, and that discount.
     */
    public function amountOf(InvoiceItem $item): LineAmount
    {
        $lineTotal = $this->lineTotalOf($item);
        $discount = $this->discountOf($item, $lineTotal);

        return new LineAmount($lineTotal - $discount, $discount);
    }

    /**
     * The item tax on the given base; zero when the item has no tax.
     */
    public function taxOf(InvoiceItem $item, int $taxBase): int
    {
        $tax = $item->getTaxInput();

        if ($tax === null) {
            return 0;
        }

        if (! $item->isTaxPercentage()) {
            return Money::toMinor($tax, $this->decimals);
        }

        if ($this->pricesIncludeTax) {
            return Money::includedTaxOf($taxBase, $tax);
        }

        return Money::percentOf($taxBase, $tax);
    }

    /**
     * The printed line total: the gross line as entered, or the net line plus its tax.
     */
    public function subTotalOf(int $amount, int $tax): int
    {
        if ($this->pricesIncludeTax) {
            return $amount;
        }

        return $amount + $tax;
    }

    /**
     * Unit price times quantity, rounded once.
     */
    private function lineTotalOf(InvoiceItem $item): int
    {
        $unitPrice = Money::toMinor($item->price_per_unit, $this->decimals);

        return Money::multiply($unitPrice, $item->quantity);
    }

    private function discountOf(InvoiceItem $item, int $lineTotal): int
    {
        $discount = $item->getDiscountInput();

        if ($discount === null) {
            return 0;
        }

        if ($item->isDiscountPercentage()) {
            return Money::percentOf($lineTotal, $discount);
        }

        return Money::toMinor($discount, $this->decimals);
    }
}
