<?php

namespace Mc0de\Invoices\Calculation;

use Mc0de\Invoices\Classes\InvoiceItem;
use Mc0de\Invoices\Support\Money;

/**
 * Calculates the amounts of a single item in minor units.
 */
final class ItemCalculator
{
    public function __construct(
        private int $decimals,
        private bool $pricesIncludeTax,
    ) {}

    /**
     * The item total after the item discount, and that discount.
     */
    public function amountOf(InvoiceItem $item): ItemAmounts
    {
        $total = $this->totalOf($item);
        $discount = $this->discountOf($item, $total);

        return new ItemAmounts($total - $discount, $discount);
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
     * The printed item total: the gross amount as entered, or the net amount plus its tax.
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
    private function totalOf(InvoiceItem $item): int
    {
        $unitPrice = Money::toMinor($item->price_per_unit, $this->decimals);

        return Money::multiply($unitPrice, $item->quantity);
    }

    private function discountOf(InvoiceItem $item, int $total): int
    {
        $discount = $item->getDiscountInput();

        if ($discount === null) {
            return 0;
        }

        if ($item->isDiscountPercentage()) {
            return Money::percentOf($total, $discount);
        }

        return Money::toMinor($discount, $this->decimals);
    }
}
