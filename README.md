![![Banner]](https://banners.beyondco.de/Laravel%20Invoices.png?theme=light&packageManager=composer+require&packageName=mc0de%2Flaravel-invoices&pattern=architect&style=style_1&description=PDFs+made+easy&md=1&showWatermark=0&fontSize=100px&images=document-download)

# Laravel Invoices

[![Latest Stable Version](https://poser.pugx.org/mc0de/laravel-invoices/v/stable?2)](https://packagist.org/packages/mc0de/laravel-invoices)
[![Total Downloads](https://poser.pugx.org/mc0de/laravel-invoices/downloads?2)](https://packagist.org/packages/mc0de/laravel-invoices)
[![Latest Unstable Version](https://poser.pugx.org/mc0de/laravel-invoices/v/unstable)](https://packagist.org/packages/mc0de/laravel-invoices)
[![License](https://poser.pugx.org/mc0de/laravel-invoices/license)](https://packagist.org/packages/mc0de/laravel-invoices)

[![version 5](https://img.shields.io/badge/v5%20maintenance-yes-green?style=flat)](https://packagist.org/packages/mc0de/laravel-invoices)
[![version 4](https://img.shields.io/badge/v4%20maintenance-no-red?style=flat)](https://packagist.org/packages/mc0de/laravel-invoices)

This Laravel package provides an easy to use interface to generate **Invoice PDF files** with your provided data.

Invoice file can be stored, downloaded, streamed on any of the filesystems you have configured. Supports different templates and locales.

## Upgrading to 5.0

> [!IMPORTANT]
> 5.0 is a major release. The package has a **new name** (`mc0de/laravel-invoices`, was `laraveldaily/laravel-invoices`), a **new namespace** (`Mc0de\Invoices`, was `LaravelDaily\Invoices`) and **new calculations** that can change printed figures by a cent. Follow the steps below in order.

**Requirements:** PHP 8.3+ and Laravel 13. Still on Laravel 12 or older? Stay on [4.x](PREVIOUS.md).

### Step 1: Replace the package

```bash
composer remove laraveldaily/laravel-invoices
composer require mc0de/laravel-invoices:^5.0
```

### Step 2: Update the namespace

Search and replace `LaravelDaily\Invoices` with `Mc0de\Invoices` everywhere in your app, including the published `config/invoices.php` (its `seller.class` points to `\LaravelDaily\Invoices\Classes\Seller::class`). Then check nothing is left:

```bash
grep -rn "LaravelDaily" app config resources routes tests
```

### Step 3: Update the config

Your published `config/invoices.php` keeps working once the namespace is fixed. To use [tax-included prices](#tax-included-prices), add the new key (or republish with `php artisan vendor:publish --tag=invoices.config --force`):

```php
'prices_include_tax' => false,
```

The default template and translations have not changed, so published views and translations need no update.

### Step 4: Replace removed APIs

| Removed in 5.0 | Use instead |
|---|---|
| `PricingService` | `$invoice->calculate()` before rendering |
| `InvoiceItem::calculate*()`, invoice `calculate*()` helpers, `applyColspan()` | `$invoice->calculate()` (idempotent) |
| `overrideTotals()`, `taxableAmount()`, `totalAmount()`, `InvoiceItem::subTotalPrice()` | [Manual mode](#manual-mode): `withoutCalculations()`, `withTotals()` and item `total()` |
| Public `$sequence`, `$filename` | `getSequence()`, `getFilename()` |
| Public `$discount_percentage` | `getDiscountInput()` / `isDiscountPercentage()` |
| `InvoiceItem::$tax_percentage`, `InvoiceItem::$discount_percentage` | `getTaxInput()` / `isTaxPercentage()`, `getDiscountInput()` / `isDiscountPercentage()` |
| `INVOICES_PATH` constant | none |

Manual and automatic modes never mix: mixing them throws a `ConflictingAdjustmentException`.

### Step 5: Check behaviour changes

These need no code change, but can change what you see or what throws.

**Figures on the PDF**

- **Cents may shift compared to 4.x.** Every amount is now rounded once per item, half away from zero, in integer minor units, so a total can differ by a cent from what 4.x printed. The new figures always add up.
- **Invoice discounts with item taxes now reduce the tax.** The discount is shared across the items and taxes are worked out on the discounted amounts.
- **"Taxable amount" row** is shown whenever the invoice has any tax (item, invoice or shipping), and it now includes shipping. Previously it only showed with an invoice tax rate.

**Validation and exceptions**

- **New exceptions.** The package throws `Mc0de\Invoices\Exceptions\*` instead of plain `\Exception`. They all extend `InvoiceException`, which extends `\Exception`, so existing `catch (Exception $e)` blocks still work. See [Exceptions](#exceptions).
- **Input rules.** Negative discounts or taxes, discount percentages above 100 and discounts larger than their item or the items now throw a `ConflictingAdjustmentException`. Credit notes use negative prices, and discounts and fixed taxes follow their sign. See [Input rules and credit notes](#input-rules-and-credit-notes).
- **A zero counts as set.** `hasTax()` and `hasDiscount()` are true for `taxByPercent(0)` or `discount(0)`, so `taxByPercent(0)` on an item plus `taxRate()` on the invoice throws a `ConflictingAdjustmentException`.
- **`calculate()` validates first,** so a missing buyer, item title or price throws an `InvalidInvoiceException` instead of failing during the calculation.
- **Logo:** only local paths and `data:image/` URIs are accepted; remote URLs throw an `InvalidLogoException`.

**Runtime**

- **The `invoice` container binding is no longer shared.** Every resolve of `app('invoice')` and every call through the `Invoice` facade gives a fresh instance, so no state or cached PDF leaks between calls. Chain calls on the instance a facade call returns (`Invoice::make()->...`) rather than making separate facade calls.
- **`render()` no longer caches:** every call renders the PDF again from the current figures.
- **`Seller` now extends `Party`** and fills its attributes from `invoices.seller.attributes` in its constructor.

**New, opt-in**

- **Taxed shipping:** `shipping($amount, taxRate: 21)`. Without a rate it stays untaxed as before.
- **Tax-included prices:** set `prices_include_tax` in the config or call `pricesIncludeTax()`. The default `false` keeps the old behaviour.

## Features
- Taxes - fixed or rate - for item or for invoice
- Discounts - fixed or by percentage - for item or for invoice
- Shipping - add shipping price to your invoices
- Automatic calculation - provide minimal set of information, or calculate yourself and provide what to print (manual mode)
- Tax-included prices - opt-in, the tax is worked out from the price you enter
- Exact money - integer minor units internally, honours the configured number of decimals
- Due date
- Easy to customize currency format
- Serial numbers as you like it
- Templates
- Translations
- Global settings and overrides on-the-fly

## Installation

Via Composer

```bash
$ composer require mc0de/laravel-invoices:^5.0
```

> Upgrading from `laraveldaily/laravel-invoices` or 4.x? See [Upgrading to 5.0](#upgrading-to-50). [Older versions](PREVIOUS.md)

After installing Laravel Invoices, publish its assets, views, translations and config using the `invoices:install` Artisan command:

```bash
$ php artisan invoices:install
```

### Updates

Since it is evolving fast you might want to have latest template after update using Artisan command:

```bash
$ php artisan invoices:update
```
> It will give a warning if you really want to override default resources

Or alternatively it can be done separately.

```bash
$ php artisan vendor:publish --tag=invoices.views --force
```

```bash
$ php artisan vendor:publish --tag=invoices.translations --force
```

## Basic Usage

**RandomController.php**
```php
use Mc0de\Invoices\Invoice;
use Mc0de\Invoices\Classes\Buyer;
use Mc0de\Invoices\Classes\InvoiceItem;

// ...

$customer = new Buyer([
    'name'          => 'John Doe',
    'custom_fields' => [
        'email' => 'test@example.com',
    ],
]);

$item = InvoiceItem::make('Service 1')->pricePerUnit(2);

$invoice = Invoice::make()
    ->buyer($customer)
    ->discountByPercent(10)
    ->taxRate(15)
    ->shipping(1.99)
    ->addItem($item);

return $invoice->stream();
```

See result [Invoice_AA_00001.pdf](examples/invoice_AA_00001.pdf).

## Advanced Usage

``` php
use Mc0de\Invoices\Invoice;
use Mc0de\Invoices\Classes\Party;
use Mc0de\Invoices\Classes\InvoiceItem;

// ...

$client = new Party([
    'name'          => 'Roosevelt Lloyd',
    'phone'         => '(520) 318-9486',
    'custom_fields' => [
        'note'        => 'IDDQD',
        'business id' => '365#GG',
    ],
]);

$customer = new Party([
    'name'          => 'Ashley Medina',
    'address'       => 'The Green Street 12',
    'code'          => '#22663214',
    'custom_fields' => [
        'order number' => '> 654321 <',
    ],
]);

$items = [
    InvoiceItem::make('Service 1')
        ->description('Your product or service description')
        ->pricePerUnit(47.79)
        ->quantity(2)
        ->discount(10),
    InvoiceItem::make('Service 2')->pricePerUnit(71.96)->quantity(2),
    InvoiceItem::make('Service 3')->pricePerUnit(4.56),
    InvoiceItem::make('Service 4')->pricePerUnit(87.51)->quantity(7)->discount(4)->units('kg'),
    InvoiceItem::make('Service 5')->pricePerUnit(71.09)->quantity(7)->discountByPercent(9),
    InvoiceItem::make('Service 6')->pricePerUnit(76.32)->quantity(9),
    InvoiceItem::make('Service 7')->pricePerUnit(58.18)->quantity(3)->discount(3),
    InvoiceItem::make('Service 8')->pricePerUnit(42.99)->quantity(4)->discountByPercent(3),
    InvoiceItem::make('Service 9')->pricePerUnit(33.24)->quantity(6)->units('m2'),
    InvoiceItem::make('Service 11')->pricePerUnit(97.45)->quantity(2),
    InvoiceItem::make('Service 12')->pricePerUnit(92.82),
    InvoiceItem::make('Service 13')->pricePerUnit(12.98),
    InvoiceItem::make('Service 14')->pricePerUnit(160)->units('hours'),
    InvoiceItem::make('Service 15')->pricePerUnit(62.21)->discountByPercent(5),
    InvoiceItem::make('Service 16')->pricePerUnit(2.80),
    InvoiceItem::make('Service 17')->pricePerUnit(56.21),
    InvoiceItem::make('Service 18')->pricePerUnit(66.81)->discountByPercent(8),
    InvoiceItem::make('Service 19')->pricePerUnit(76.37),
    InvoiceItem::make('Service 20')->pricePerUnit(55.80),
];

$notes = [
    'your multiline',
    'additional notes',
    'in regards of delivery or something else',
];
$notes = implode("<br>", $notes);

$invoice = Invoice::make('receipt')
    ->series('BIG')
    // ability to include translated invoice status
    // in case it was paid
    ->status(__('invoices::invoice.paid'))
    ->sequence(667)
    ->serialNumberFormat('{SEQUENCE}/{SERIES}')
    ->seller($client)
    ->buyer($customer)
    ->date(now()->subWeeks(3))
    ->dateFormat('m/d/Y')
    ->payUntilDays(14)
    ->currencySymbol('$')
    ->currencyCode('USD')
    ->currencyFormat('{SYMBOL}{VALUE}')
    ->currencyThousandsSeparator('.')
    ->currencyDecimalPoint(',')
    ->filename($client->name . ' ' . $customer->name)
    ->addItems($items)
    ->notes($notes)
    ->logo(public_path('vendor/invoices/sample-logo.png'))
    // You can additionally save generated invoice to configured disk
    ->save('public');

$link = $invoice->url();
// Then send email to party with link

// And return invoice itself to browser or have a different view
return $invoice->stream();
```

See result [Roosevelt Lloyd Ashley Medina.pdf](examples/Roosevelt%20Lloyd%20Ashley%20Medina.pdf).

### Alternatives using facade

Optionally you can use a facade to make new party or item

```php
use Invoice;

$customer = Invoice::makeParty([
    'name' => 'John Doe',
]);

$item = Invoice::makeItem('Your service or product title')->pricePerUnit(9.99);

return Invoice::make()->buyer($customer)->addItem($item)->stream();
```

## Calculation modes

An invoice is either **automatic** (default) or **manual**. The two never mix.

```
Invoice::make()
├── automatic (default): the package calculates every figure
│   ├── tax excluded (default): per item ->taxByPercent() / per invoice ->taxRate()
│   ├── tax included ->pricesIncludeTax(): per item / per invoice
│   ├── discount: per item ->discountByPercent() / ->discountAmount(); per invoice ->discountByPercent() (shared across item-taxed items)
│   └── shipping ->shipping(4.99, taxRate: 21)
└── manual ->withoutCalculations(): every figure is yours
    ├── items: InvoiceItem->pricePerUnit()->quantity()->discountAmount()->taxAmount()->total()
    ├── totals: ->withTotals(discount:, taxableAmount:, taxes:, total:, shippingTax:)
    └── optional checks: ->ensureTotalsAddUp() (throws) / ->totalsAddUp() (bool)
```

All money is calculated in integer minor units (cents) using the configured `currency.decimals`, so totals add up to the last cent, also for non-whole quantities such as `0.333`. Calling `calculate()` (or rendering) more than once always gives the same result.

### Taxes and discounts

Tax and discount can be set on every item or on the invoice, never on both at once. Setting either twice on the same item or invoice throws a `ConflictingAdjustmentException`. A zero counts as set: `taxByPercent(0)` is a real zero-rated tax line.

```php
use Mc0de\Invoices\Invoice;
use Mc0de\Invoices\Classes\Buyer;
use Mc0de\Invoices\Classes\InvoiceItem;

// Tax on items (different rates per item)
Invoice::make()
    ->buyer(new Buyer(['name' => 'John Doe']))
    ->addItem(InvoiceItem::make('Book')->pricePerUnit(10)->taxByPercent(9))
    ->addItem(InvoiceItem::make('Pen')->pricePerUnit(2.5)->quantity(4)->taxByPercent(21)->discountByPercent(10));

// Tax and discount on the invoice
Invoice::make()
    ->buyer(new Buyer(['name' => 'John Doe']))
    ->taxRate(21)            // or ->totalTaxes(5.00) for a fixed amount
    ->discountByPercent(10)  // or ->totalDiscount(5.00) for a fixed amount
    ->addItem(InvoiceItem::make('Service')->pricePerUnit(100));
```

- **Invoice discount with item taxes:** the discount is shared across the items in proportion to their amounts (remainder cents are allocated so the shares add up exactly), and each item's tax is worked out on its discounted amount. The discount therefore reduces the tax.
- **Item totals:** an item's printed total (`sub_total_price`) is its amount after discount plus its tax in tax-excluded mode, and its gross amount as entered in tax-included mode.
- **Taxable amount:** the "Taxable amount" row is shown whenever the invoice has any tax (item, invoice or shipping). It equals the total minus the taxes, so everything net, shipping included.
- **Item tax column:** with a shared invoice discount, an item's tax is the tax on its discounted amount, so in tax-excluded mode the item tax column already reflects the item's share of the discount.
- **Tax rate row:** with an invoice tax rate (`taxRate()`), the "Tax rate" row shows the invoice-level rate only. Shipping can have its own rate, which is never shown as a rate row; its tax is part of "Total taxes".

#### Input rules and credit notes

Discounts and taxes are entered as magnitudes and checked when calculating; a broken rule throws a `ConflictingAdjustmentException`:

- Fixed amounts and percentages can never be negative. A discount percentage is at most 100; a tax percentage has no upper limit.
- An item discount can never be larger than the item, and an invoice discount never larger than the items total.
- In tax-included mode a fixed tax is part of the gross amount, so it can never be larger than that amount.

For a credit note, enter negative prices (`pricePerUnit(-100)`). Discounts and fixed taxes then apply with the sign of the amount they adjust: on an item of −100, `discount(10)` gives −90 and `tax(21)` gives −21, and `discountByPercent(10)` on an invoice of −100 at 21% gives a taxable amount of −90.00, taxes of −18.90 and a total of −108.90. A credit note's discount figures are negative too. When an invoice mixes positive and negative items, an invoice discount reduces the net items total and takes its sign: it is shared across the items on the side of the net (the returned items when the net is a credit, so their taxes shrink with it) and can never exceed the net. For example, +10.00 and −100.00 at 21% with `discountByPercent(10)` give a discount of −9.00, a taxable amount of −81.00, taxes of −17.01 and a total of −98.01.

### Tax-included prices

By default prices are net and tax is added on top. When you want to enter the final price (tax included) switch the invoice to tax-included mode and the package works the tax out of the price:

```php
$invoice = Invoice::make()
    ->buyer(new Buyer(['name' => 'John Doe']))
    ->pricesIncludeTax()
    ->addItem(InvoiceItem::make('Service')->pricePerUnit(12.10)->taxByPercent(21));

// tax 2.10, taxable amount 10.00, total 12.10
```

In this mode every amount you enter is gross: item prices, fixed discounts and shipping include tax, and a fixed tax amount is the tax portion of a gross amount. Prices and item totals are printed as entered, and the invoice total is always exactly what you entered; rounding only moves cents between the taxable amount and the tax.

To make it the default for all invoices set `prices_include_tax` to `true` in the config (it is `false` by default). `pricesIncludeTax(bool)` overrides the config per invoice, so `pricesIncludeTax(false)` forces tax-excluded prices. Manual mode ignores the flag.

### Shipping

```php
$invoice->shipping(4.99);                  // untaxed
$invoice->shipping(4.99, taxRate: 21);     // taxed at 21%
```

Shipping follows the invoice's mode (gross in tax-included mode). Shipping tax is part of "Total taxes". `shipping_amount` shows the amount as entered.

### Manual mode

If you calculate everything yourself, call `withoutCalculations()` and give the figures to print. The package does no arithmetic on them.

```php
use Mc0de\Invoices\Invoice;
use Mc0de\Invoices\Classes\Buyer;
use Mc0de\Invoices\Classes\InvoiceItem;

$invoice = Invoice::make()
    ->buyer(new Buyer(['name' => 'John Doe']))
    ->withoutCalculations()
    ->addItem(
        InvoiceItem::make('Consulting')
            ->pricePerUnit(100)
            ->quantity(2)
            ->discountAmount(10)
            ->taxAmount(39.90)
            ->total(229.90)
    )
    ->withTotals(discount: 10.00, taxableAmount: 190.00, taxes: 39.90, total: 229.90)
    ->ensureTotalsAddUp(); // optional: throws InvalidInvoiceException when a figure is off

return $invoice->stream();
```

- Every item needs `title()`, `pricePerUnit()` (the template prints it) and `total()`, and the invoice needs a `total` (`withTotals(total: ...)`), otherwise an `InvalidInvoiceException` is thrown. Other figures are optional; a missing one hides its row.
- `withTotals()` takes named arguments (`discount`, `taxableAmount`, `taxes`, `total`, `shippingTax`) and merges: only the arguments you give replace stored values.
- **Discount:** when items carry a discount (`discountAmount()`), `discount` is the sum of the item discounts, which are already inside the item totals. Otherwise `discount` is an invoice discount taken off the sum of the item totals.
- **Taxed shipping:** `shipping()` is entered net, and its tax goes in `shippingTax`. `taxes` includes the shipping tax.
- **Checks are opt-in.** Rendering prints your figures as given and never checks them. Call `totalsAddUp()` (returns a bool) or `ensureTotalsAddUp()` (throws an `InvalidInvoiceException` naming the first figure that does not match) when you want to verify them. They compare integer minor units, in this order:
  1. `discount` equals the sum of the item discounts (when items carry discounts);
  2. `total` equals the sum of the item totals, minus the invoice discount, plus shipping and `shippingTax`;
  3. `taxes` equals the sum of the item taxes plus `shippingTax` (when items carry taxes or `shippingTax` is given);
  4. `taxableAmount` plus `taxes` equals `total` (when both are given).

  In automatic mode both calculate first and always pass.
- Percentages and other calculation inputs (`taxRate()`, `totalTaxes()`, `discountByPercent()`, `totalDiscount()`, `taxByPercent()`, a shipping tax rate) cannot be used in manual mode, and `withTotals()` or an item `total()` cannot be used in automatic mode. Both throw a `ConflictingAdjustmentException` when rendering or calculating.

### Conditional building

`Invoice` and `InvoiceItem` use Laravel's `Conditionable` trait, so `when()` and `unless()` are available:

```php
$invoice = Invoice::make()
    ->buyer($customer)
    ->when($order->isPaid(), fn (Invoice $invoice) => $invoice->status(__('invoices::invoice.paid')))
    ->unless($order->isTaxFree(), fn (Invoice $invoice) => $invoice->taxRate(21));
```

### Logo

`logo()` accepts a local file path or an image data URI (`data:image/...`). `getLogo()` returns the logo as a data URI, so the template never depends on paths.

- The file must exist and be an image; a data URI must start with `data:image/`.
- Remote URLs and any other `scheme://` value (`http://`, `https://`, `ftp://`, `phar://`...) are rejected with an `InvalidLogoException`. The package never fetches anything remotely.
- The path must come from your code, never from user input.
- DomPDF may not render SVG logos; prefer PNG or JPEG.

### Exceptions

All exceptions live in `Mc0de\Invoices\Exceptions`:

| Exception | Thrown when |
| --- | --- |
| `InvoiceException` | Base class, extends `\Exception`, so an existing `catch (Exception $e)` keeps working. |
| `InvalidInvoiceException` | Buyer, seller or items are missing, an item has no title or price, manual mode is missing an item total or the invoice total, or `ensureTotalsAddUp()` finds a figure that does not add up. `calculate()` validates first, so this is thrown before any calculation. |
| `ConflictingAdjustmentException` | Tax or discount is set on both items and invoice, or set twice; a discount or tax is negative or a discount percentage is above 100; a discount is larger than its item or the items; a tax-included fixed tax is larger than its gross amount; manual and automatic inputs are mixed. |
| `InvalidLogoException` | The logo file is missing, is not an image, or is a URL or non-image data URI. |

```php
use Mc0de\Invoices\Exceptions\InvoiceException;

try {
    return $invoice->stream();
} catch (InvoiceException $e) {
    report($e);
}
```

## Templates

After publishing assets you can modify or make your own template for invoices.

Templates are stored in the `resources/views/vendor/invoices/templates` directory. There you will find `default.blade.php` template which is used by default.

You can specify which template to use by calling `template` method on Invoice object.

For example if you have `resources/views/vendor/invoices/templates/my_company.blade.php` it should look like this:

```php
Invoice::make('receipt')->template('my_company');
```

Too see how things work in a template you can view `default.blade.php` as an example.

## Config

``` php
return [
    'date' => [
        /**
         * Carbon date format
         */
        'format'         => 'Y-m-d',
        /**
         * Due date for payment since invoice's date.
         */
        'pay_until_days' => 7,
    ],

    'serial_number' => [
        'series'           => 'AA',
        'sequence'         => 1,
        /**
         * Sequence will be padded accordingly, for ex. 00001
         */
        'sequence_padding' => 5,
        'delimiter'        => '.',
        /**
         * Supported tags {SERIES}, {DELIMITER}, {SEQUENCE}
         * Example: AA.00001
         */
        'format'           => '{SERIES}{DELIMITER}{SEQUENCE}',
    ],

    'currency' => [
        'code'                => 'eur',
        /**
         * Usually cents
         * Used when spelling out the amount and if your currency has decimals.
         *
         * Example: Amount in words: Eight hundred fifty thousand sixty-eight EUR and fifteen ct.
         */
        'fraction'            => 'ct.',
        'symbol'              => '€',
        /**
         * Example: 19.00
         */
        'decimals'            => 2,
        /**
         * Example: 1.99
         */
        'decimal_point'       => '.',
        /**
         * By default empty.
         * Example: 1,999.00
         */
        'thousands_separator' => '',
        /**
         * Supported tags {VALUE}, {SYMBOL}, {CODE}
         * Example: 1.99 €
         */
        'format'              => '{VALUE} {SYMBOL}',
    ],

    'paper' => [
        // A4 = 210 mm x 297 mm = 595 pt x 842 pt
        'size'        => 'a4',
        'orientation' => 'portrait',
    ],

    'disk' => 'local',

    /**
     * Whether item prices already include tax.
     *
     * By default prices are tax excluded and tax is added on top.
     * Set to true to treat prices as gross and back the tax out of them.
     * Invoice::pricesIncludeTax() overrides this per invoice.
     * Ignored when using Invoice::withoutCalculations().
     */
    'prices_include_tax' => false,

    'seller' => [
        /**
         * Class used in templates via $invoice->seller
         *
         * Must implement Mc0de\Invoices\Contracts\PartyContract
         *      or extend Mc0de\Invoices\Classes\Party
         */
        'class' => \Mc0de\Invoices\Classes\Seller::class,

        /**
         * Default attributes for Seller::class
         */
        'attributes' => [
            'name'          => 'Towne, Smith and Ebert',
            'address'       => '89982 Pfeffer Falls Damianstad, CO 66972-8160',
            'code'          => '41-1985581',
            'vat'           => '123456789',
            'phone'         => '760-355-3930',
            'custom_fields' => [
                /**
                 * Custom attributes for Seller::class
                 *
                 * Used to display additional info on Seller section in invoice
                 * attribute => value
                 */
                'SWIFT' => 'BANK101',
            ],
        ],
    ],
];
```

## Available Methods
Almost every configuration value can be overrided dynamically by methods.

## Invoice
#### General
- addItem(InvoiceItem $item)
- addItems(Iterable)
- name(string)
- status(string) - invoice status [paid/due] if needed
- seller(PartyContract)
- buyer(PartyContract)
- setCustomData(mixed) - allows user to attach additional data to invoice
- getCustomData() - retrieves additional data to use in template
- template(string)
- logo(string) - local file path or `data:image/` URI, see [Logo](#logo)
- getLogo() - returns the logo as a data URI, used in template to avoid path issues
- filename(string) - overrides automatic filename
- getFilename() - custom filename or the generated one, always ends in `.pdf`
- when($condition, callable) / unless($condition, callable) - apply changes conditionally

#### Taxes, discounts and shipping
- taxRate(float) - invoice tax by percent
- totalTaxes(float $amount, bool $byPercent = false) - invoice tax, fixed amount by default
- discountByPercent(float) - invoice discount by percent
- totalDiscount(float $amount, bool $byPercent = false) - invoice discount, fixed amount by default
- shipping(float $amount, ?float $taxRate = null) - shipping amount with optional own tax rate
- pricesIncludeTax(bool $include = true) - entered amounts include tax, overrides `prices_include_tax` config
- calculate() - validates, then calculates results from inputs (also done automatically on render), safe to call repeatedly
- validate() - checks buyer, seller and items

#### Manual mode
- withoutCalculations() - switch to manual mode, all figures come from you
- withTotals(?float $discount, ?float $taxableAmount, ?float $taxes, ?float $total, ?float $shippingTax) - invoice figures, named arguments, merges
- totalsAddUp() - bool, whether the figures add up to the cent (optional check, never run on render)
- ensureTotalsAddUp() - throws `InvalidInvoiceException` naming the first figure that does not add up (optional check, never run on render)

#### Serial number
- series(string)
- sequence(int)
- getSequence() - returns the padded sequence, for ex. 00001
- delimiter(string)
- sequencePadding(int)
- serialNumberFormat(string)
- getSerialNumber() - returns formatted serial number

#### Date
- date(CarbonInterface)
- dateFormat(string) - Carbon format of date
- payUntilDays(int) - Days payment due since invoice issued
- getDate() - returns formatted date
- getPayUntilDate() - return formatted due date

#### Currency
- currencyCode(string) - EUR, USD etc.
- currencyFraction(string) - Cents, Centimes, Pennies etc.
- currencySymbol(string)
- currencyDecimals(int)
- currencyDecimalPoint(string)
- currencyThousandsSeparator(string)
- currencyFormat(string)
- getAmountInWords(float, ?string $locale) - Spells out float to words, second parameter is locale
- getTotalAmountInWords() - spells out total_amount
- formatCurrency(float) - returns formatted value with currency settings '$ 1,99'

#### File
- stream() - opens invoice in browser
- download() - offers to download invoice
- save($disk) - saves invoice to storage, use ->filename() for filename, see `getFilename()`
- url() - return url of saved invoice
- toHtml() - render html view instead of pdf

## InvoiceItem
- make(string) - [static function] same as `(new InvoiceItem())->title(string)`
- title(string) - product or service name
- description(string) - additional information for service entry
- units(string) - measurement units of item (adds units columns if set)
- quantity(float) - amount of units of item
- pricePerUnit(float)
- discount(float) - discount in currency
- discountByPercent(float) - discount by percents discountByPercent(15) means 15%
- discountAmount(float) - same as `discount()`, fixed discount in currency
- tax(float) - tax in currency
- taxAmount(float) - same as `tax()`, fixed tax in currency
- taxByPercent(float)
- total(float) - item total, only for manual mode (`withoutCalculations()`)
- when($condition, callable) / unless($condition, callable) - apply changes conditionally

## Testing

``` bash
$ composer test
```

## Security

If you discover any security related issues, please email mysticcode@gmail.com instead of using the issue tracker.

## Author

- [David Lun][link-author]

## History

This package was previously published as [`laraveldaily/laravel-invoices`](https://packagist.org/packages/laraveldaily/laravel-invoices) (1.x–4.x).
Since 5.0 it is maintained by its original author as `mc0de/laravel-invoices`, in agreement with LaravelDaily.

To move from the old package, follow [Upgrading to 5.0](#upgrading-to-50).

## Thank you

Many thanks to the LaravelDaily team for hosting and supporting this package for so long. It would not be where it is today without them.

Thank you also to all contributors, translators and users of the earlier versions. Your issues and pull requests shaped what 5.x is now.

## License

GPL-3.0-only. Please see the [license file](LICENSE.md) for more information.

[ico-version]: https://img.shields.io/packagist/v/mc0de/laravel-invoices.svg?style=flat-square
[ico-downloads]: https://img.shields.io/packagist/dt/mc0de/laravel-invoices.svg?style=flat-square
[ico-travis]: https://img.shields.io/travis/mc0de/laravel-invoices/main.svg?style=flat-square
[ico-styleci]: https://styleci.io/repos/12345678/shield

[link-packagist]: https://packagist.org/packages/mc0de/laravel-invoices
[link-downloads]: https://packagist.org/packages/mc0de/laravel-invoices
[link-travis]: https://travis-ci.org/mc0de/laravel-invoices
[link-styleci]: https://styleci.io/repos/12345678
[link-author]: https://github.com/mc0de
