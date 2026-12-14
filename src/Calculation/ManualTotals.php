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
     * The first figure that does not add up, checked in order: total, taxable amount, taxes.
     *
     * Taxable amount and taxes are only checked against the figures that were given.
     */
    public function mismatchOf(Invoice $invoice): ?InvalidInvoiceException
    {
        $decimals = $invoice->currency_decimals;
        $minor = fn (?float $amount): int => Money::toMinor($amount ?? 0.0, $decimals);
        $major = fn (int $amount): float => Money::toMajor($amount, $decimals);
        $totals = $invoice->getManualTotals();

        $total = $minor($totals['total']);
        $itemsTotal = $invoice->items->sum(fn (InvoiceItem $item): int => $minor($item->getTotalInput()));
        $expectedTotal = $itemsTotal - $minor($totals['discount']) + $minor($invoice->shipping_amount);

        if ($total !== $expectedTotal) {
            return InvalidInvoiceException::totalsDoNotAddUp('total', $major($expectedTotal), $major($total));
        }

        if ($totals['taxableAmount'] !== null && $totals['taxes'] !== null) {
            $expectedTaxable = $total - $minor($totals['taxes']);

            if ($minor($totals['taxableAmount']) !== $expectedTaxable) {
                return InvalidInvoiceException::totalsDoNotAddUp('taxable amount', $major($expectedTaxable), $totals['taxableAmount']);
            }
        }

        $taxedItems = $invoice->items->filter(fn (InvoiceItem $item): bool => $item->hasTax());

        if ($taxedItems->isNotEmpty() && $totals['taxes'] !== null) {
            $itemTaxes = $taxedItems->sum(fn (InvoiceItem $item): int => $minor($item->getTaxInput()));

            if ($minor($totals['taxes']) !== $itemTaxes) {
                return InvalidInvoiceException::totalsDoNotAddUp('taxes', $major($itemTaxes), $totals['taxes']);
            }
        }

        return null;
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
