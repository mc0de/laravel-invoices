<?php

use Mc0de\Invoices\Classes\InvoiceItem;
use Mc0de\Invoices\Exceptions\ConflictingAdjustmentException;
use Mc0de\Invoices\Exceptions\InvalidInvoiceException;
use Mc0de\Invoices\Invoice;
use Mc0de\Invoices\Support\Money;

/**
 * A manual invoice whose figures add up: items 12.10 + 10.90, discount 3, shipping 5, total 25.
 *
 * @param  array{discount?: float, taxableAmount?: float, taxes?: float, total?: float}  $totals
 */
function manualInvoice(array $totals = ['discount' => 3, 'taxableAmount' => 22, 'taxes' => 3, 'total' => 25]): Invoice
{
    return invoiceWith(
        InvoiceItem::make('Desk')->pricePerUnit(10)->total(12.10)->taxAmount(2.10),
        InvoiceItem::make('Chair')->pricePerUnit(10)->total(10.90)->taxAmount(0.90),
    )
        ->withoutCalculations()
        ->shipping(5)
        ->withTotals(...$totals);
}

/**
 * The message of the exception the callback throws.
 */
function messageOf(callable $callback): string
{
    try {
        $callback();
    } catch (InvalidInvoiceException $exception) {
        return $exception->getMessage();
    }

    throw new RuntimeException('Expected an InvalidInvoiceException.');
}

it('accepts and renders a consistent manual invoice', function () {
    $invoice = manualInvoice();

    expect($invoice->isCalculated())->toBeFalse()
        ->and($invoice->totalsAddUp())->toBeTrue()
        ->and($invoice->ensureTotalsAddUp())->toBe($invoice)
        ->and($invoice->total_amount)->toBeMinorUnits(2500)
        ->and($invoice->total_taxes)->toBeMinorUnits(300)
        ->and($invoice->total_discount)->toBeMinorUnits(300)
        ->and($invoice->taxable_amount)->toBeMinorUnits(2200)
        ->and($invoice->tax_rate)->toBeNull()
        ->and($invoice->items[0]->sub_total_price)->toBeMinorUnits(1210)
        ->and($invoice->items[0]->tax)->toBeMinorUnits(210)
        ->and($invoice->hasItemTax)->toBeTrue()
        ->and($invoice->table_columns)->toBe(Invoice::TABLE_COLUMNS + 1)
        ->and($invoice->toHtml()->render())->toContain($invoice->formatCurrency(25))
        ->and($invoice->render()->output)->not->toBeEmpty();
});

it('merges the totals given in several calls', function () {
    $invoice = manualInvoice(['discount' => 3, 'total' => 26])->withTotals(total: 25);

    expect($invoice->totalsAddUp())->toBeTrue()
        ->and($invoice->total_discount)->toBeMinorUnits(300)
        ->and($invoice->total_taxes)->toBeNull()
        ->and($invoice->hasItemOrInvoiceTax())->toBeFalse();
});

it('names each broken figure', function (array $totals, string $message) {
    $invoice = manualInvoice($totals);

    expect($invoice->totalsAddUp())->toBeFalse()
        ->and(messageOf(fn () => $invoice->ensureTotalsAddUp()))->toBe($message);
})->with([
    'total' => [
        ['discount' => 3, 'taxableAmount' => 22, 'taxes' => 3, 'total' => 26],
        'Invoice totals do not add up: total is 26, expected 25.',
    ],
    'taxable amount' => [
        ['discount' => 3, 'taxableAmount' => 21, 'taxes' => 3, 'total' => 25],
        'Invoice totals do not add up: taxable amount is 21, expected 22.',
    ],
    'taxes' => [
        ['discount' => 3, 'taxes' => 4, 'total' => 25],
        'Invoice totals do not add up: taxes is 4, expected 3.',
    ],
    'taxes before taxable amount' => [
        ['discount' => 3, 'taxableAmount' => 22, 'taxes' => 4, 'total' => 25],
        'Invoice totals do not add up: taxes is 4, expected 3.',
    ],
    'rounded figure' => [
        ['discount' => 3, 'taxableAmount' => 20.996, 'taxes' => 3, 'total' => 25],
        'Invoice totals do not add up: taxable amount is 21, expected 22.',
    ],
]);

it('checks item discounts against the discount without subtracting them again', function () {
    $invoice = invoiceWith(InvoiceItem::make('Desk')->pricePerUnit(100)->discountAmount(10)->taxAmount(18.9)->total(108.9))
        ->withoutCalculations()
        ->withTotals(discount: 10, taxableAmount: 90, taxes: 18.9, total: 108.9);

    expect($invoice->totalsAddUp())->toBeTrue()
        ->and($invoice->total_discount)->toBeMinorUnits(1000);
});

it('names a discount that is not the sum of the item discounts', function () {
    $invoice = invoiceWith(
        InvoiceItem::make('Desk')->pricePerUnit(100)->discountAmount(10)->total(90),
        InvoiceItem::make('Chair')->pricePerUnit(50)->discountAmount(5)->total(45),
    )
        ->withoutCalculations()
        ->withTotals(discount: 10, total: 135);

    expect($invoice->totalsAddUp())->toBeFalse()
        ->and(messageOf(fn () => $invoice->ensureTotalsAddUp()))->toBe('Invoice totals do not add up: discount is 10, expected 15.');
});

it('adds taxed shipping to the taxes and the total', function () {
    $invoice = invoiceWith(InvoiceItem::make('Desk')->pricePerUnit(100)->taxAmount(21)->total(121))
        ->withoutCalculations()
        ->shipping(10)
        ->withTotals(taxableAmount: 110, taxes: 23.10, shippingTax: 2.10, total: 133.10);

    expect($invoice->totalsAddUp())->toBeTrue()
        ->and($invoice->getManualTotals()['shippingTax'])->toBe(2.10)
        ->and($invoice->total_taxes)->toBeMinorUnits(2310)
        ->and($invoice->total_amount)->toBeMinorUnits(13310);
});

it('names taxes that leave out the shipping tax', function () {
    $invoice = invoiceWith(InvoiceItem::make('Desk')->pricePerUnit(100)->taxAmount(21)->total(121))
        ->withoutCalculations()
        ->shipping(10)
        ->withTotals(taxes: 21, shippingTax: 2.10, total: 133.10);

    expect(messageOf(fn () => $invoice->ensureTotalsAddUp()))->toBe('Invoice totals do not add up: taxes is 21, expected 23.1.');
});

it('checks the shipping tax of untaxed items', function () {
    $invoice = invoiceWith(item(100)->total(100))
        ->withoutCalculations()
        ->shipping(10)
        ->withTotals(taxes: 2.10, shippingTax: 2.10, total: 112.10);

    expect($invoice->totalsAddUp())->toBeTrue();
});

it('names a total that leaves out the shipping tax', function () {
    $invoice = invoiceWith(InvoiceItem::make('Desk')->pricePerUnit(100)->taxAmount(21)->total(121))
        ->withoutCalculations()
        ->shipping(10)
        ->withTotals(taxes: 23.10, shippingTax: 2.10, total: 131);

    expect(messageOf(fn () => $invoice->ensureTotalsAddUp()))->toBe('Invoice totals do not add up: total is 131, expected 133.1.');
});

it('requires every item total and the invoice total', function (Invoice $invoice, string $message) {
    expect(fn () => $invoice->calculate())->toThrow(InvalidInvoiceException::class, $message);
})->with([
    'item total' => [fn () => invoiceWith(item(10))->withoutCalculations()->withTotals(total: 10), 'InvoiceItem: total not defined for "Item".'],
    'invoice total' => [fn () => invoiceWith(item(10)->total(10))->withoutCalculations()->withTotals(discount: 0), 'Invoice: total not defined.'],
]);

it('names the missing figure', function () {
    expect(InvalidInvoiceException::missingItemTotal('Desk')->getMessage())->toBe('InvoiceItem: total not defined for "Desk".')
        ->and(InvalidInvoiceException::missingTotal()->getMessage())->toBe('Invoice: total not defined.')
        ->and(InvalidInvoiceException::totalsDoNotAddUp('total', 25, 26)->getMessage())->toBe('Invoice totals do not add up: total is 26, expected 25.');
});

it('rejects calculation inputs in manual mode', function (Closure $configure, string $input) {
    $invoice = $configure(invoiceWith(item(10)->total(10))->withoutCalculations()->withTotals(total: 10));

    expect(fn () => $invoice->calculate())
        ->toThrow(ConflictingAdjustmentException::class, ConflictingAdjustmentException::calculationInputInManualMode($input)->getMessage());
})->with([
    'invoice tax rate' => [fn (Invoice $invoice) => $invoice->taxRate(21), 'taxRate()'],
    'invoice fixed tax' => [fn (Invoice $invoice) => $invoice->totalTaxes(2), 'totalTaxes()'],
    'invoice percentage discount' => [fn (Invoice $invoice) => $invoice->discountByPercent(10), 'discountByPercent()'],
    'invoice fixed discount' => [fn (Invoice $invoice) => $invoice->totalDiscount(1), 'totalDiscount()'],
    'item tax rate' => [fn (Invoice $invoice) => $invoice->addItem(item(5)->total(5)->taxByPercent(21)), 'InvoiceItem taxByPercent()'],
    'item percentage discount' => [fn (Invoice $invoice) => $invoice->addItem(item(5)->total(5)->discountByPercent(10)), 'InvoiceItem discountByPercent()'],
    'shipping tax rate' => [fn (Invoice $invoice) => $invoice->shipping(5, 21), 'shipping tax rate'],
]);

it('rejects manual figures in automatic mode', function (Invoice $invoice, string $input) {
    expect(fn () => $invoice->calculate())
        ->toThrow(ConflictingAdjustmentException::class, ConflictingAdjustmentException::manualFigureInAutomaticMode($input)->getMessage());
})->with([
    'invoice totals' => [fn () => invoiceWith(item(10))->withTotals(total: 1), 'withTotals()'],
    'item total' => [fn () => invoiceWith(item(10)->total(1)), 'InvoiceItem total()'],
]);

it('checks modes when calculating, whatever the setter order', function () {
    $invoice = invoiceWith(item(10)->total(10))->withTotals(total: 10);

    expect(fn () => $invoice->calculate())->toThrow(ConflictingAdjustmentException::class);

    expect($invoice->withoutCalculations()->totalsAddUp())->toBeTrue();
});

it('ignores the tax-included flag in manual mode', function () {
    $invoice = manualInvoice()->pricesIncludeTax();

    expect($invoice->ensureTotalsAddUp())->toBe($invoice)
        ->and($invoice->total_amount)->toBeMinorUnits(2500);
});

it('always adds up in automatic mode', function () {
    $invoice = invoiceWith(item(12.10)->taxByPercent(21), item(10.90)->taxByPercent(9))
        ->pricesIncludeTax()
        ->discountByPercent(10)
        ->shipping(5);

    expect($invoice->isCalculated())->toBeTrue()
        ->and($invoice->totalsAddUp())->toBeTrue()
        ->and($invoice->ensureTotalsAddUp())->toBe($invoice)
        ->and(Money::toMinor($invoice->total_amount, 2))->toBe(2570);
});

it('matches the fixed setters with discountAmount and taxAmount', function () {
    $named = invoiceWith(item(10)->discountAmount(2)->taxAmount(1))->calculate();
    $fixed = invoiceWith(item(10)->discount(2)->tax(1))->calculate();

    expect(Money::toMinor($named->items[0]->sub_total_price, 2))->toBe(Money::toMinor($fixed->items[0]->sub_total_price, 2))
        ->and(Money::toMinor($named->items[0]->discount, 2))->toBe(200)
        ->and(Money::toMinor($named->items[0]->tax, 2))->toBe(100)
        ->and(Money::toMinor($named->total_amount, 2))->toBe(Money::toMinor($fixed->total_amount, 2));
});

it('is conditionable', function () {
    expect(Invoice::make()->when(true, fn (Invoice $invoice) => $invoice->pricesIncludeTax())->arePricesTaxInclusive())->toBeTrue()
        ->and(InvoiceItem::make('a')->unless(false, fn (InvoiceItem $item) => $item->quantity(2))->quantity)->toBe(2.0);
});
