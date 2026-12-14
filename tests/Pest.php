<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Tests are bound to PHPUnit\Framework\TestCase by default. Bind tests that
| need a booted Laravel application to an Orchestra Testbench test case
| with pest()->extend(...)->in('...').
|
*/

use Mc0de\Invoices\Classes\Buyer;
use Mc0de\Invoices\Classes\InvoiceItem;
use Mc0de\Invoices\Invoice;
use Mc0de\Invoices\Support\Money;
use Mc0de\Invoices\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/

expect()->extend('toBeMinorUnits', function (int $minor, int $decimals = 2) {
    expect($this->value)->toBeFloat()
        ->and(Money::toMinor($this->value, $decimals))->toBe($minor);

    return $this;
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/

/**
 * A renderable invoice for a buyer with the given items.
 */
function invoiceWith(InvoiceItem ...$items): Invoice
{
    return Invoice::make()
        ->buyer(new Buyer(['name' => 'Buyer']))
        ->addItems($items);
}

/**
 * An item with a title and a unit price.
 */
function item(float $pricePerUnit, float $quantity = 1.0): InvoiceItem
{
    return InvoiceItem::make('Item')->pricePerUnit($pricePerUnit)->quantity($quantity);
}

/**
 * Assert, in integer minor units, that every calculated figure of the invoice adds up to the cent.
 */
function expectInvoiceAddsUp(Invoice $invoice, float $shippingTax = 0.0): void
{
    $decimals = $invoice->currency_decimals;
    $minor = fn (?float $amount): int => Money::toMinor($amount ?? 0.0, $decimals);
    $sumOf = fn (string $property): int => $invoice->items->sum(fn (InvoiceItem $item): int => $minor($item->{$property}));

    $totalAmount = $minor($invoice->total_amount);
    $totalTaxes = $minor($invoice->total_taxes);
    $shipping = $minor($invoice->shipping_amount);
    $shippingTaxMinor = $minor($shippingTax);

    if ($invoice->taxable_amount !== null) {
        expect($minor($invoice->taxable_amount) + $totalTaxes)->toBe($totalAmount);
    }

    if ($invoice->hasItemTax) {
        expect($sumOf('tax') + $shippingTaxMinor)->toBe($totalTaxes);
    }

    $shares = $invoice->items->map(fn (InvoiceItem $item): int => $minor($item->discount_share));

    if ($shares->contains(fn (int $share): bool => $share !== 0)) {
        expect($shares->sum())->toBe($minor($invoice->total_discount));
    }

    $invoiceDiscount = 0;

    if ($invoice->hasDiscount()) {
        $invoiceDiscount = $minor($invoice->total_discount);
    }

    if ($invoice->arePricesTaxInclusive()) {
        expect($sumOf('sub_total_price') - $invoiceDiscount + $shipping)->toBe($totalAmount);

        return;
    }

    $invoiceTax = 0;

    if (! $invoice->hasItemTax) {
        $invoiceTax = $totalTaxes - $shippingTaxMinor;
    }

    expect($sumOf('sub_total_price') - $invoiceDiscount + $invoiceTax + $shipping + $shippingTaxMinor)->toBe($totalAmount);
}

/**
 * Assert, in integer minor units, that the totals block adds up: taxable amount plus taxes is the total.
 */
function expectTotalsAddUp(Invoice $invoice): void
{
    $decimals = $invoice->currency_decimals;

    expect(Money::toMinor($invoice->taxable_amount ?? 0.0, $decimals) + Money::toMinor($invoice->total_taxes ?? 0.0, $decimals))
        ->toBe(Money::toMinor($invoice->total_amount, $decimals));
}
