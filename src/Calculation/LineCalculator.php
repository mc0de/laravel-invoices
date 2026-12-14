<?php

namespace Mc0de\Invoices\Calculation;

use Mc0de\Invoices\Classes\InvoiceItem;
use Mc0de\Invoices\Exceptions\ConflictingAdjustmentException;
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
     *
     * @throws ConflictingAdjustmentException
     */
    public function amountOf(InvoiceItem $item): LineAmount
    {
        $override = $item->getSubTotalOverride();

        if ($override !== null) {
            return $this->overriddenAmountOf($item, $override);
        }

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
     * An overridden line is not calculated: its fixed discount and tax are already inside the override,
     * so its amount before tax is the override, less the fixed tax when prices exclude tax.
     *
     * @throws ConflictingAdjustmentException
     */
    private function overriddenAmountOf(InvoiceItem $item, float $override): LineAmount
    {
        if ($item->isDiscountPercentage() || $item->isTaxPercentage()) {
            throw ConflictingAdjustmentException::percentageOnOverriddenLine((string) $item->title);
        }

        $subTotal = Money::toMinor($override, $this->decimals);
        $discount = Money::toMinor($item->getDiscountInput() ?? 0.0, $this->decimals);

        if ($this->pricesIncludeTax) {
            return new LineAmount($subTotal, $discount);
        }

        $tax = Money::toMinor($item->getTaxInput() ?? 0.0, $this->decimals);

        return new LineAmount($subTotal - $tax, $discount);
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
