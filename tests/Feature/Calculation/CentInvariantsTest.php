<?php

use Mc0de\Invoices\Classes\Buyer;
use Mc0de\Invoices\Invoice;
use Mc0de\Invoices\Support\Money;

/**
 * Integer division of positive numbers, rounded half away from zero.
 */
function centInvariantsRoundedQuotient(int $numerator, int $denominator): int
{
    return intdiv(2 * $numerator + $denominator, 2 * $denominator);
}

/**
 * An item's entered gross in minor units, from exact integer arithmetic only.
 */
function centInvariantsEnteredGrossMinor(float $price, float $quantity): int
{
    $priceMinor = (int) round($price * 100);
    $quantityThousandths = (int) round($quantity * 1000);

    return centInvariantsRoundedQuotient($priceMinor * $quantityThousandths, 1000);
}

/**
 * Shipping tax in minor units, computed independently of the calculator.
 */
function centInvariantsShippingTaxMinor(int $shippingMinor, int $rate, bool $inclusive): int
{
    if ($inclusive) {
        return centInvariantsRoundedQuotient($shippingMinor * $rate, 100 + $rate);
    }

    return centInvariantsRoundedQuotient($shippingMinor * $rate, 100);
}

/**
 * An item's percentage tax in minor units from exact integer arithmetic, for an item without a shared invoice discount.
 */
function centInvariantsItemTaxMinor(int $amountMinor, float $rate, bool $inclusive): int
{
    $rateTenths = (int) round($rate * 10);

    if ($inclusive) {
        return centInvariantsRoundedQuotient($amountMinor * $rateTenths, 1000 + $rateTenths);
    }

    return centInvariantsRoundedQuotient($amountMinor * $rateTenths, 1000);
}

dataset('quantities', [0.5, 2.75, 0.333, 1.125, 7.77]);
dataset('prices', [9.99, 0.01, 33.33]);
dataset('modes', ['exclusive' => false, 'inclusive' => true]);
dataset('tax setups', ['item 21%', 'item 21% and 9%', 'item 5.5%', 'invoice 7.7%']);
dataset('discount setups', ['no discount', 'item 10%', 'invoice 3.33 fixed', 'invoice 12.5%']);
dataset('shipping setups', ['no shipping', 'shipping 4.99 at 21%']);

it('adds up to the last cent', function (float $quantity, float $price, bool $inclusive, string $tax, string $discount, string $shipping) {
    $entries = [[$price, $quantity], [19.99, 1.0], [0.10, 3.0]];
    $itemRates = match ($tax) {
        'item 21%' => [21.0, 21.0, 21.0],
        'item 21% and 9%' => [21.0, 9.0, 21.0],
        'item 5.5%' => [5.5, 5.5, 5.5],
        default => [null, null, null],
    };

    $invoice = Invoice::make()->buyer(new Buyer(['name' => 'Buyer']))->pricesIncludeTax($inclusive);

    foreach ($entries as $index => [$itemPrice, $itemQuantity]) {
        $item = item($itemPrice, $itemQuantity);

        if ($itemRates[$index] !== null) {
            $item->taxByPercent($itemRates[$index]);
        }

        if ($discount === 'item 10%') {
            $item->discountByPercent(10);
        }

        $invoice->addItem($item);
    }

    if ($tax === 'invoice 7.7%') {
        $invoice->taxRate(7.7);
    }

    if ($discount === 'invoice 3.33 fixed') {
        $invoice->totalDiscount(3.33);
    }

    if ($discount === 'invoice 12.5%') {
        $invoice->discountByPercent(12.5);
    }

    $shippingTax = 0;

    if ($shipping !== 'no shipping') {
        $invoice->shipping(4.99, 21);
        $shippingTax = centInvariantsShippingTaxMinor(499, 21, $inclusive);
    }

    $invoice->calculate();

    expectInvoiceAddsUp($invoice, $shippingTax / 100);

    $hasSharedDiscount = str_starts_with($discount, 'invoice');

    if ($itemRates[0] !== null && ! $hasSharedDiscount) {
        foreach ($entries as $index => [$itemPrice, $itemQuantity]) {
            $amount = centInvariantsEnteredGrossMinor($itemPrice, $itemQuantity);

            if ($discount === 'item 10%') {
                $amount -= centInvariantsRoundedQuotient($amount * 10, 100);
            }

            $tax = centInvariantsItemTaxMinor($amount, $itemRates[$index], $inclusive);
            $subTotal = $amount + $tax;

            if ($inclusive) {
                $subTotal = $amount;
            }

            expect(Money::toMinor($invoice->items[$index]->tax, 2))->toBe($tax)
                ->and(Money::toMinor($invoice->items[$index]->sub_total_price, 2))->toBe($subTotal);
        }
    }

    if ($inclusive) {
        $entered = array_sum(array_map(fn (array $item): int => centInvariantsEnteredGrossMinor(...$item), $entries));
        $discountMinor = Money::toMinor($invoice->total_discount ?? 0.0, 2);
        $shippingMinor = $shipping === 'no shipping' ? 0 : 499;

        expect(Money::toMinor($invoice->total_amount, 2))->toBe($entered - $discountMinor + $shippingMinor);
    }
})->with('quantities', 'prices', 'modes', 'tax setups', 'discount setups', 'shipping setups');

it('adds up with fixed, percentage, untaxed and credit items, shipping and a shared discount', function (bool $inclusive) {
    $invoice = invoiceWith(
        item(12.34, 2.5)->tax(0.50),
        item(19.99, 0.333)->taxByPercent(21),
        item(7.77, 1.125)->taxByPercent(9),
        item(5.55, 3.0),
        item(-1.00)->taxByPercent(21),
    )->pricesIncludeTax($inclusive)->shipping(4.99, 21)->discountByPercent(17)->calculate();

    expectInvoiceAddsUp($invoice, centInvariantsShippingTaxMinor(499, 21, $inclusive) / 100);
})->with(['exclusive' => false, 'inclusive' => true]);
