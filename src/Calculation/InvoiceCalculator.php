<?php

namespace Mc0de\Invoices\Calculation;

use Mc0de\Invoices\Classes\InvoiceItem;
use Mc0de\Invoices\Exceptions\ConflictingAdjustmentException;
use Mc0de\Invoices\Invoice;
use Mc0de\Invoices\Support\Money;

/**
 * Calculates every result of an invoice from its inputs.
 *
 * Inputs are only read, results are overwritten from scratch, so calculating again gives the same result.
 */
final class InvoiceCalculator
{
    private int $decimals = 2;

    /**
     * @throws ConflictingAdjustmentException
     */
    public function calculate(Invoice $invoice): void
    {
        $this->assertNoManualFigures($invoice);
        $this->assertNoConflicts($invoice);

        $this->decimals = $invoice->currency_decimals;

        self::calculateColumns($invoice);

        $itemCalculator = new ItemCalculator($this->decimals, $invoice->arePricesTaxInclusive());
        $amounts = $this->itemAmountsOf($invoice, $itemCalculator);
        $discount = $this->invoiceDiscountOf($invoice, $this->sumOf($amounts));
        $shares = $this->discountSharesOf($invoice, $discount, $amounts);
        $items = $this->calculateItems($invoice, $itemCalculator, $amounts, $shares);

        $itemsAfterDiscount = $items['total'] - $discount;
        $shipping = $this->toMinor($invoice->shipping_amount ?? 0.0);
        $shippingTax = $this->shippingTaxOf($invoice, $shipping);
        $totals = $this->totalsOf($invoice, $itemsAfterDiscount, $items['tax'], $shipping, $shippingTax);

        $invoice->total_discount = $this->totalDiscountOf($invoice, $discount, $items['discount']);
        $invoice->total_taxes = $this->totalTaxesOf($invoice, $totals['taxes']);
        $invoice->tax_rate = $this->invoiceTaxRateOf($invoice);
        $invoice->total_amount = $this->toMajor($totals['total']);
        $invoice->taxable_amount = $this->taxableAmountOf($invoice, $totals['taxable']);
    }

    /**
     * Taxable amount, taxes and total in minor units.
     *
     * @param  int  $itemsAfterDiscount  Items total minus the invoice discount.
     * @return array{taxable: int, taxes: int, total: int}
     */
    private function totalsOf(Invoice $invoice, int $itemsAfterDiscount, int $itemTaxes, int $shipping, int $shippingTax): array
    {
        $invoiceTax = $this->invoiceTaxOf($invoice, $itemsAfterDiscount);
        $taxes = $this->taxesOf($invoice, $invoiceTax, $itemTaxes) + $shippingTax;
        $total = $this->totalAmountOf($invoice, $itemsAfterDiscount, $invoiceTax, $shipping, $shippingTax);

        return ['taxable' => $total - $taxes, 'taxes' => $taxes, 'total' => $total];
    }

    /**
     * The invoice tax when the invoice has one, otherwise the sum of the item taxes; shipping tax excluded.
     */
    private function taxesOf(Invoice $invoice, int $invoiceTax, int $itemTaxes): int
    {
        if ($invoice->hasTax()) {
            return $invoiceTax;
        }

        return $itemTaxes;
    }

    /**
     * Figures given for manual mode never mix with calculated ones.
     *
     * @throws ConflictingAdjustmentException
     */
    private function assertNoManualFigures(Invoice $invoice): void
    {
        if ($invoice->hasManualTotals()) {
            throw ConflictingAdjustmentException::manualFigureInAutomaticMode('withTotals()');
        }

        if ($invoice->items->contains(fn (InvoiceItem $item): bool => $item->getTotalInput() !== null)) {
            throw ConflictingAdjustmentException::manualFigureInAutomaticMode('InvoiceItem total()');
        }
    }

    /**
     * @throws ConflictingAdjustmentException
     */
    private function assertNoConflicts(Invoice $invoice): void
    {
        foreach ($invoice->items as $item) {
            if ($item->hasTax() && $invoice->hasTax()) {
                throw ConflictingAdjustmentException::taxOnItemsAndInvoice();
            }

            if ($item->hasDiscount() && $invoice->hasDiscount()) {
                throw ConflictingAdjustmentException::discountOnItemsAndInvoice();
            }
        }
    }

    /**
     * Each item's amount before tax, keyed like the items.
     *
     * @return array<int, ItemAmounts>
     */
    private function itemAmountsOf(Invoice $invoice, ItemCalculator $itemCalculator): array
    {
        $amounts = [];

        foreach ($invoice->items as $key => $item) {
            $amounts[$key] = $itemCalculator->amountOf($item);
        }

        return $amounts;
    }

    /**
     * @param  array<int, ItemAmounts>  $amounts
     */
    private function sumOf(array $amounts): int
    {
        return array_sum(array_map(fn (ItemAmounts $item): int => $item->amount, $amounts));
    }

    /**
     * Share an invoice discount across item-taxed items, so each item's tax is on its discounted amount.
     *
     * Shares add up to the discount exactly; without item taxes every share is zero.
     *
     * @param  array<int, ItemAmounts>  $amounts
     * @return array<int, int>
     *
     * @throws ConflictingAdjustmentException
     */
    private function discountSharesOf(Invoice $invoice, int $discount, array $amounts): array
    {
        $weights = array_map(fn (ItemAmounts $item): int => max(0, $item->amount), $amounts);

        if (! $invoice->hasItemTax || $discount <= 0) {
            return array_map(fn (int $weight): int => 0, $weights);
        }

        if ($discount > array_sum($weights)) {
            throw ConflictingAdjustmentException::discountExceedsItems();
        }

        return Money::allocate($discount, $weights);
    }

    /**
     * Write each item's results and return their sums in minor units.
     *
     * @param  array<int, ItemAmounts>  $amounts
     * @param  array<int, int>  $shares
     * @return array{total: int, discount: int, tax: int}
     */
    private function calculateItems(Invoice $invoice, ItemCalculator $itemCalculator, array $amounts, array $shares): array
    {
        $sums = ['total' => 0, 'discount' => 0, 'tax' => 0];

        foreach ($invoice->items as $key => $item) {
            $itemAmounts = $amounts[$key];
            $tax = $itemCalculator->taxOf($item, $itemAmounts->amount - $shares[$key]);
            $subTotal = $itemCalculator->subTotalOf($itemAmounts->amount, $tax);

            $this->writeItemResults($item, $itemAmounts, $tax, $subTotal, $shares[$key]);

            $sums['total'] += $subTotal;
            $sums['discount'] += $itemAmounts->discount;
            $sums['tax'] += $tax;
        }

        return $sums;
    }

    private function writeItemResults(InvoiceItem $item, ItemAmounts $amounts, int $tax, int $subTotal, int $discountShare): void
    {
        $item->discount = $this->toMajor($amounts->discount);
        $item->tax = $this->toMajor($tax);
        $item->sub_total_price = $this->toMajor($subTotal);
        $item->discount_share = $this->toMajor($discountShare);
    }

    /**
     * Item table flags and column count, computed from scratch; used in both modes.
     */
    public static function calculateColumns(Invoice $invoice): void
    {
        $invoice->hasItemUnits = $invoice->items->contains(fn (InvoiceItem $item): bool => $item->hasUnits());
        $invoice->hasItemDiscount = $invoice->items->contains(fn (InvoiceItem $item): bool => $item->hasDiscount());
        $invoice->hasItemTax = $invoice->items->contains(fn (InvoiceItem $item): bool => $item->hasTax());

        $optionalColumns = array_filter([$invoice->hasItemUnits, $invoice->hasItemDiscount, $invoice->hasItemTax]);

        $invoice->table_columns = Invoice::TABLE_COLUMNS + count($optionalColumns);
    }

    /**
     * @param  int  $itemsTotal  Items before tax (gross in tax-inclusive mode).
     */
    private function invoiceDiscountOf(Invoice $invoice, int $itemsTotal): int
    {
        $discount = $invoice->getDiscountInput();

        if ($discount === null) {
            return 0;
        }

        if ($invoice->isDiscountPercentage()) {
            return Money::percentOf($itemsTotal, $discount);
        }

        return $this->toMinor($discount);
    }

    /**
     * @param  int  $taxBase  Items total minus the invoice discount; gross in tax-inclusive mode.
     */
    private function invoiceTaxOf(Invoice $invoice, int $taxBase): int
    {
        $tax = $invoice->getTaxInput();

        if ($tax !== null && $invoice->isTaxPercentage() && $invoice->arePricesTaxInclusive()) {
            return Money::includedTaxOf($taxBase, $tax);
        }

        return $this->invoiceTaxOnNetOf($invoice, $taxBase);
    }

    /**
     * The invoice tax on a net amount: a percentage of it, or the fixed amount as entered.
     */
    private function invoiceTaxOnNetOf(Invoice $invoice, int $net): int
    {
        $tax = $invoice->getTaxInput();

        if ($tax === null) {
            return 0;
        }

        if ($invoice->isTaxPercentage()) {
            return Money::percentOf($net, $tax);
        }

        return $this->toMinor($tax);
    }

    /**
     * Gross amounts already hold their tax, so only tax-exclusive totals add it on top.
     *
     * @param  int  $itemsAfterDiscount  Items total minus the invoice discount.
     */
    private function totalAmountOf(Invoice $invoice, int $itemsAfterDiscount, int $invoiceTax, int $shipping, int $shippingTax): int
    {
        if ($invoice->arePricesTaxInclusive()) {
            return $itemsAfterDiscount + $shipping;
        }

        return $itemsAfterDiscount + $invoiceTax + $shipping + $shippingTax;
    }

    private function totalDiscountOf(Invoice $invoice, int $invoiceDiscount, int $itemDiscounts): ?float
    {
        if ($invoice->hasDiscount()) {
            return $this->toMajor($invoiceDiscount);
        }

        if ($invoice->hasItemDiscount) {
            return $this->toMajor($itemDiscounts);
        }

        return null;
    }

    private function totalTaxesOf(Invoice $invoice, int $taxes): ?float
    {
        if (! $invoice->hasItemOrInvoiceTax()) {
            return null;
        }

        return $this->toMajor($taxes);
    }

    /**
     * Everything net of tax, shipping included; only shown when the invoice has any tax.
     */
    private function taxableAmountOf(Invoice $invoice, int $taxable): ?float
    {
        if (! $invoice->hasItemOrInvoiceTax()) {
            return null;
        }

        return $this->toMajor($taxable);
    }

    private function shippingTaxOf(Invoice $invoice, int $shipping): int
    {
        $rate = $invoice->getShippingTaxRate();

        if ($rate === null) {
            return 0;
        }

        if ($invoice->arePricesTaxInclusive()) {
            return Money::includedTaxOf($shipping, $rate);
        }

        return Money::percentOf($shipping, $rate);
    }

    private function invoiceTaxRateOf(Invoice $invoice): ?float
    {
        if ($invoice->isTaxPercentage()) {
            return $invoice->getTaxInput();
        }

        return null;
    }

    private function toMinor(float $amount): int
    {
        return Money::toMinor($amount, $this->decimals);
    }

    private function toMajor(int $minor): float
    {
        return Money::toMajor($minor, $this->decimals);
    }
}
