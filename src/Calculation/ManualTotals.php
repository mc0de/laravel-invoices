<?php

namespace Mc0de\Invoices\Calculation;

use Mc0de\Invoices\Classes\InvoiceItem;
use Mc0de\Invoices\Exceptions\ConflictingAdjustmentException;
use Mc0de\Invoices\Exceptions\InvalidInvoiceException;
use Mc0de\Invoices\Invoice;
use Mc0de\Invoices\Support\Money;

/**
 * Copies the user's figures of an invoice without calculations into its results, and checks they add up.
 *
 * No arithmetic is done on the figures themselves; checks compare integer minor units.
 */
final class ManualTotals
{
    private int $decimals = 2;

    /**
     * @throws ConflictingAdjustmentException
     * @throws InvalidInvoiceException
     */
    public function apply(Invoice $invoice): void
    {
        $this->assertNoCalculationInputs($invoice);
        $this->assertRequiredFigures($invoice);

        InvoiceCalculator::calculateColumns($invoice);

        foreach ($invoice->items as $item) {
            $item->sub_total_price = $item->getTotalInput();
            $item->discount = $item->getDiscountInput() ?? 0.0;
            $item->tax = $item->getTaxInput() ?? 0.0;
            $item->discount_share = 0.0;
        }

        $totals = $invoice->getManualTotals();

        $invoice->total_discount = $totals['discount'];
        $invoice->taxable_amount = $totals['taxableAmount'];
        $invoice->total_taxes = $totals['taxes'];
        $invoice->total_amount = $totals['total'];
        $invoice->tax_rate = null;
    }

    /**
     * The first figure that does not add up, checked in order: discount, total, taxes, taxable amount.
     *
     * Each figure is only checked when it was given; messages report figures rounded to minor units.
     */
    public function mismatchOf(Invoice $invoice): ?InvalidInvoiceException
    {
        $this->decimals = $invoice->currency_decimals;

        return $this->discountMismatchOf($invoice)
            ?? $this->totalMismatchOf($invoice)
            ?? $this->taxesMismatchOf($invoice)
            ?? $this->taxableAmountMismatchOf($invoice);
    }

    /**
     * When items carry discounts, the invoice discount is their sum.
     */
    private function discountMismatchOf(Invoice $invoice): ?InvalidInvoiceException
    {
        $discount = $invoice->getManualTotals()['discount'];

        if ($discount === null || ! $this->hasItemDiscounts($invoice)) {
            return null;
        }

        $itemDiscounts = $this->sumOfItems($invoice, fn (InvoiceItem $item): ?float => $item->getDiscountInput());

        return $this->mismatch('discount', $itemDiscounts, $discount);
    }

    /**
     * Item totals minus the invoice discount, plus shipping and its tax.
     */
    private function totalMismatchOf(Invoice $invoice): ?InvalidInvoiceException
    {
        $totals = $invoice->getManualTotals();
        $itemsTotal = $this->sumOfItems($invoice, fn (InvoiceItem $item): ?float => $item->getTotalInput());
        $shipping = $this->toMinor($invoice->shipping_amount) + $this->toMinor($totals['shippingTax']);
        $expected = $itemsTotal - $this->invoiceDiscountOf($invoice) + $shipping;

        return $this->mismatch('total', $expected, (float) $totals['total']);
    }

    /**
     * Item taxes plus the shipping tax, when either is given.
     */
    private function taxesMismatchOf(Invoice $invoice): ?InvalidInvoiceException
    {
        $totals = $invoice->getManualTotals();
        $hasTaxedItems = $invoice->items->contains(fn (InvoiceItem $item): bool => $item->hasTax());

        if ($totals['taxes'] === null || (! $hasTaxedItems && $totals['shippingTax'] === null)) {
            return null;
        }

        $itemTaxes = $this->sumOfItems($invoice, fn (InvoiceItem $item): ?float => $item->getTaxInput());

        return $this->mismatch('taxes', $itemTaxes + $this->toMinor($totals['shippingTax']), $totals['taxes']);
    }

    /**
     * The total minus the taxes, when both taxable amount and taxes are given.
     */
    private function taxableAmountMismatchOf(Invoice $invoice): ?InvalidInvoiceException
    {
        $totals = $invoice->getManualTotals();

        if ($totals['taxableAmount'] === null || $totals['taxes'] === null) {
            return null;
        }

        $expected = $this->toMinor($totals['total']) - $this->toMinor($totals['taxes']);

        return $this->mismatch('taxable amount', $expected, $totals['taxableAmount']);
    }

    /**
     * Item discounts are already inside the item totals, so only an invoice discount is subtracted.
     */
    private function invoiceDiscountOf(Invoice $invoice): int
    {
        if ($this->hasItemDiscounts($invoice)) {
            return 0;
        }

        return $this->toMinor($invoice->getManualTotals()['discount']);
    }

    private function hasItemDiscounts(Invoice $invoice): bool
    {
        return $invoice->items->contains(fn (InvoiceItem $item): bool => $item->hasDiscount());
    }

    /**
     * @param  callable(InvoiceItem): ?float  $figure
     */
    private function sumOfItems(Invoice $invoice, callable $figure): int
    {
        return $invoice->items->sum(fn (InvoiceItem $item): int => $this->toMinor($figure($item)));
    }

    /**
     * @param  int  $expected  The expected figure in minor units.
     * @param  float  $given  The figure as given.
     */
    private function mismatch(string $figure, int $expected, float $given): ?InvalidInvoiceException
    {
        $givenMinor = $this->toMinor($given);

        if ($givenMinor === $expected) {
            return null;
        }

        return InvalidInvoiceException::totalsDoNotAddUp($figure, $this->toMajor($expected), $this->toMajor($givenMinor));
    }

    private function toMinor(?float $amount): int
    {
        return Money::toMinor($amount ?? 0.0, $this->decimals);
    }

    private function toMajor(int $minor): float
    {
        return Money::toMajor($minor, $this->decimals);
    }

    /**
     * Inputs the package would calculate from never mix with the user's figures.
     *
     * @throws ConflictingAdjustmentException
     */
    private function assertNoCalculationInputs(Invoice $invoice): void
    {
        if ($invoice->hasTax() && $invoice->isTaxPercentage()) {
            throw ConflictingAdjustmentException::calculationInputInManualMode('taxRate()');
        }

        if ($invoice->hasTax()) {
            throw ConflictingAdjustmentException::calculationInputInManualMode('totalTaxes()');
        }

        if ($invoice->hasDiscount() && $invoice->isDiscountPercentage()) {
            throw ConflictingAdjustmentException::calculationInputInManualMode('discountByPercent()');
        }

        if ($invoice->hasDiscount()) {
            throw ConflictingAdjustmentException::calculationInputInManualMode('totalDiscount()');
        }

        if ($invoice->getShippingTaxRate() !== null) {
            throw ConflictingAdjustmentException::calculationInputInManualMode('shipping tax rate');
        }

        foreach ($invoice->items as $item) {
            if ($item->isTaxPercentage()) {
                throw ConflictingAdjustmentException::calculationInputInManualMode('InvoiceItem taxByPercent()');
            }

            if ($item->isDiscountPercentage()) {
                throw ConflictingAdjustmentException::calculationInputInManualMode('InvoiceItem discountByPercent()');
            }
        }
    }

    /**
     * @throws InvalidInvoiceException
     */
    private function assertRequiredFigures(Invoice $invoice): void
    {
        foreach ($invoice->items as $item) {
            if ($item->getTotalInput() === null) {
                throw InvalidInvoiceException::missingItemTotal((string) $item->title);
            }
        }

        if ($invoice->getManualTotals()['total'] === null) {
            throw InvalidInvoiceException::missingTotal();
        }
    }
}
