<?php

namespace Mc0de\Invoices\Calculation;

use Mc0de\Invoices\Classes\InvoiceItem;
use Mc0de\Invoices\Exceptions\ConflictingAdjustmentException;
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
     *
     * @throws ConflictingAdjustmentException
     */
    public function amountOf(InvoiceItem $item): ItemAmounts
    {
        $total = $this->totalOf($item);
        $discount = $this->discountOf($item, $total);

        return new ItemAmounts($total - $discount, $discount);
    }

    /**
     * The item tax on its amount less its share of the invoice discount; zero when the item has no tax.
     *
     * @param  int  $amount  Item total after the item discount.
     * @param  int  $discountShare  The item's share of the invoice discount, with the sign of the amount.
     *
     * @throws ConflictingAdjustmentException
     */
    public function taxOf(InvoiceItem $item, int $amount, int $discountShare): int
    {
        $tax = $item->getTaxInput();
        $taxBase = $amount - $discountShare;

        if ($tax === null) {
            return 0;
        }

        if (! $item->isTaxPercentage()) {
            return $this->fixedTaxOf($item, $tax, $amount, $taxBase);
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

    /**
     * The item discount, with the sign of the item total: it always reduces the item's magnitude.
     *
     * @throws ConflictingAdjustmentException
     */
    private function discountOf(InvoiceItem $item, int $total): int
    {
        $discount = $item->getDiscountInput();

        if ($discount === null) {
            return 0;
        }

        if ($item->isDiscountPercentage()) {
            return Money::percentOf($total, $discount);
        }

        $magnitude = Money::toMinor($discount, $this->decimals);

        if ($magnitude > abs($total)) {
            throw ConflictingAdjustmentException::discountExceedsItem((string) $item->title);
        }

        return Money::signOf($total) * $magnitude;
    }

    /**
     * A fixed tax as entered, with the sign of the item amount; in tax-inclusive mode it is part of the gross base.
     *
     * @throws ConflictingAdjustmentException
     */
    private function fixedTaxOf(InvoiceItem $item, float $tax, int $amount, int $taxBase): int
    {
        $magnitude = Money::toMinor($tax, $this->decimals);

        if ($this->pricesIncludeTax && $magnitude > abs($taxBase)) {
            throw ConflictingAdjustmentException::taxExceedsItem((string) $item->title);
        }

        return Money::signOf($amount) * $magnitude;
    }
}
