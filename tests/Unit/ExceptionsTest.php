<?php

use Mc0de\Invoices\Exceptions\ConflictingAdjustmentException;
use Mc0de\Invoices\Exceptions\InvalidInvoiceException;
use Mc0de\Invoices\Exceptions\InvalidLogoException;
use Mc0de\Invoices\Exceptions\InvoiceException;

it('extends the base invoice exception', function (string $class) {
    expect(is_subclass_of($class, InvoiceException::class))->toBeTrue()
        ->and(is_subclass_of(InvoiceException::class, Exception::class))->toBeTrue();
})->with([InvalidInvoiceException::class, ConflictingAdjustmentException::class, InvalidLogoException::class]);

it('keeps the legacy messages', function () {
    expect(InvalidInvoiceException::missingBuyer()->getMessage())->toBe('Buyer not defined.')
        ->and(InvalidInvoiceException::missingSeller()->getMessage())->toBe('Seller not defined.')
        ->and(InvalidInvoiceException::missingItems()->getMessage())->toBe('No items to invoice defined.')
        ->and(ConflictingAdjustmentException::taxOnItemsAndInvoice()->getMessage())->toBe('Invoice: you must have taxes only on items or only on invoice.')
        ->and(ConflictingAdjustmentException::discountOnItemsAndInvoice()->getMessage())->toBe('Invoice: you must have discounts only on items or only on invoice.')
        ->and(ConflictingAdjustmentException::taxSetTwice('InvoiceItem')->getMessage())->toBe('InvoiceItem: unable to set tax twice.')
        ->and(ConflictingAdjustmentException::discountSetTwice('Invoice')->getMessage())->toBe('Invoice: unable to set discount twice.');
});

it('builds the new messages', function () {
    expect(InvalidInvoiceException::missingItemTitle()->getMessage())->toBe('InvoiceItem: title not defined.')
        ->and(InvalidInvoiceException::missingItemPrice('Widget')->getMessage())->toBe('InvoiceItem: price_per_unit not defined for "Widget".')
        ->and(ConflictingAdjustmentException::discountExceedsItems()->getMessage())->toBe('Invoice: discount is larger than the items total.')
        ->and(ConflictingAdjustmentException::discountExceedsItem('Widget')->getMessage())->toBe('InvoiceItem: discount is larger than the item total for "Widget".')
        ->and(ConflictingAdjustmentException::taxExceedsItems()->getMessage())->toBe('Invoice: tax is larger than the items total.')
        ->and(ConflictingAdjustmentException::taxExceedsItem('Widget')->getMessage())->toBe('InvoiceItem: tax is larger than the item total for "Widget".')
        ->and(ConflictingAdjustmentException::negativeAdjustment('InvoiceItem', 'tax')->getMessage())->toBe('InvoiceItem: tax cannot be negative.')
        ->and(ConflictingAdjustmentException::percentageOutOfRange('Invoice', 120.5)->getMessage())->toBe('Invoice: discount percentage must be between 0 and 100, 120.5 given.')
        ->and(InvalidLogoException::notFound('/a.png')->getMessage())->toBe('Invoice logo not found: /a.png')
        ->and(InvalidLogoException::notAnImage('/a.txt')->getMessage())->toBe('Invoice logo is not an image: /a.txt');
});
