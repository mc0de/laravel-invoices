<?php

namespace Mc0de\Invoices\Traits;

use Illuminate\Support\Str;
use Mc0de\Invoices\Calculation\InvoiceCalculator;
use Mc0de\Invoices\Calculation\ManualTotals;
use Mc0de\Invoices\Contracts\PartyContract;
use Mc0de\Invoices\Exceptions\ConflictingAdjustmentException;
use Mc0de\Invoices\Exceptions\InvalidInvoiceException;
use Mc0de\Invoices\Exceptions\InvalidLogoException;
use Mc0de\Invoices\Exceptions\InvoiceException;
use Symfony\Component\HttpFoundation\File\File;

/**
 * Trait InvoiceHelpers.
 */
trait InvoiceHelpers
{
    protected ?float $discountInput = null;

    protected bool $discountIsPercentage = false;

    protected ?float $taxInput = null;

    protected bool $taxIsPercentage = false;

    protected ?string $customFilename = null;

    protected bool $pricesIncludeTax = false;

    protected ?float $shippingTaxRate = null;

    protected bool $calculatesTotals = true;

    /**
     * Totals given by the user for an invoice without calculations.
     *
     * @var array{discount: ?float, taxableAmount: ?float, taxes: ?float, shippingTax: ?float, total: ?float}
     */
    protected array $manualTotals = ['discount' => null, 'taxableAmount' => null, 'taxes' => null, 'shippingTax' => null, 'total' => null];

    /**
     * @return $this
     */
    public function name(string $name)
    {
        $this->name = $name;

        return $this;
    }

    /**
     * @return $this
     */
    public function status(string $status)
    {
        $this->status = $status;

        return $this;
    }

    /**
     * @return $this
     */
    public function notes(string $notes)
    {
        $this->notes = $notes;

        return $this;
    }

    /**
     * @return $this
     */
    public function logo(string $logo)
    {
        $this->logo = $logo;

        return $this;
    }

    /**
     * @return $this
     *
     * @throws ConflictingAdjustmentException
     */
    public function totalTaxes(float $amount, bool $byPercent = false)
    {
        if ($this->hasTax()) {
            throw ConflictingAdjustmentException::taxSetTwice('Invoice');
        }

        $this->taxInput = $amount;
        $this->taxIsPercentage = $byPercent;

        return $this;
    }

    /**
     * @return $this
     */
    public function shipping(float $amount, ?float $taxRate = null)
    {
        $this->shipping_amount = $amount;
        $this->shippingTaxRate = $taxRate;

        return $this;
    }

    /**
     * Treat every entered amount as gross: item prices, fixed discounts and shipping include tax, and a fixed tax is the tax portion of a gross amount.
     *
     * @return $this
     */
    public function pricesIncludeTax(bool $include = true)
    {
        $this->pricesIncludeTax = $include;

        return $this;
    }

    /**
     * Switch to manual mode: every figure comes from the user and nothing is calculated.
     *
     * @return $this
     */
    public function withoutCalculations()
    {
        $this->calculatesTotals = false;

        return $this;
    }

    /**
     * The invoice totals for an invoice without calculations; only the given figures replace stored ones.
     *
     * @param  ?float  $discount  The invoice discount, or the sum of the item discounts when items carry one.
     * @param  ?float  $taxes  All taxes, the shipping tax included.
     * @param  ?float  $shippingTax  The tax on the shipping, which is entered net.
     * @return $this
     */
    public function withTotals(?float $discount = null, ?float $taxableAmount = null, ?float $taxes = null, ?float $total = null, ?float $shippingTax = null)
    {
        $given = array_filter(
            ['discount' => $discount, 'taxableAmount' => $taxableAmount, 'taxes' => $taxes, 'shippingTax' => $shippingTax, 'total' => $total],
            fn (?float $figure): bool => $figure !== null,
        );

        $this->manualTotals = array_merge($this->manualTotals, $given);

        return $this;
    }

    /**
     * @return $this
     *
     * @throws ConflictingAdjustmentException
     */
    public function taxRate(float $amount)
    {
        $this->totalTaxes($amount, true);

        return $this;
    }

    /**
     * @return $this
     *
     * @throws ConflictingAdjustmentException
     */
    public function totalDiscount(float $total_discount, bool $byPercent = false)
    {
        if ($this->discountInput !== null) {
            throw ConflictingAdjustmentException::discountSetTwice('Invoice');
        }

        $this->discountInput = $total_discount;
        $this->discountIsPercentage = $byPercent;

        return $this;
    }

    /**
     * @return $this
     *
     * @throws ConflictingAdjustmentException
     */
    public function discountByPercent(float $discount)
    {
        $this->totalDiscount($discount, true);

        return $this;
    }

    /**
     * @return $this
     */
    public function seller(PartyContract $seller)
    {
        $this->seller = $seller;

        return $this;
    }

    /**
     * @return $this
     */
    public function buyer(PartyContract $buyer)
    {
        $this->buyer = $buyer;

        return $this;
    }

    /**
     * @param  mixed  $value
     * @return $this
     */
    public function setCustomData($value)
    {
        $this->userDefinedData = $value;

        return $this;
    }

    /**
     * @return mixed
     */
    public function getCustomData()
    {
        return $this->userDefinedData;
    }

    /**
     * @return $this
     */
    public function template(string $template = 'default')
    {
        $this->template = $template;

        return $this;
    }

    /**
     * @return $this
     */
    public function filename(string $filename)
    {
        $this->customFilename = $filename;

        return $this;
    }

    /**
     * The custom filename, or one built from the name, series and sequence; always ends in .pdf.
     */
    public function getFilename(): string
    {
        return sprintf('%s.pdf', $this->customFilename ?? $this->getDefaultFilename($this->name));
    }

    /**
     * @return mixed
     */
    public function getTotalAmountInWords()
    {
        return $this->getAmountInWords($this->total_amount);
    }

    /**
     * Get the logo as a data URI.
     *
     * The logo must be a plain local file path or an image data URI. Anything with a
     * URL scheme (http, ftp, phar, ...) is rejected, and the path must come from the developer, not from user input.
     *
     * @return string
     *
     * @throws InvalidLogoException
     */
    public function getLogo()
    {
        $logo = (string) $this->logo;

        if (stripos($logo, 'data:') === 0) {
            if (stripos($logo, 'data:image/') !== 0) {
                throw InvalidLogoException::notAnImage($this->describeDataUri($logo));
            }

            return $logo;
        }

        return $this->logoFileToDataUri($logo);
    }

    private function describeDataUri(string $dataUri): string
    {
        return substr($dataUri, 0, 40).(strlen($dataUri) > 40 ? '...' : '');
    }

    private function logoFileToDataUri(string $path): string
    {
        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $path) === 1 || ! is_file($path)) {
            throw InvalidLogoException::notFound($path);
        }

        $mimeType = (new File($path))->getMimeType();

        if ($mimeType === null || ! str_starts_with($mimeType, 'image/')) {
            throw InvalidLogoException::notAnImage($path);
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw InvalidLogoException::notFound($path);
        }

        return 'data:'.$mimeType.';base64,'.base64_encode($contents);
    }

    /**
     * @return bool
     */
    public function hasTax()
    {
        return $this->taxInput !== null;
    }

    /**
     * Whether the invoice has its own discount.
     *
     * @return bool
     */
    public function hasDiscount()
    {
        return $this->discountInput !== null;
    }

    /**
     * @return bool
     */
    public function hasShipping()
    {
        return ! is_null($this->shipping_amount);
    }

    /**
     * @return bool
     */
    public function hasTotalAmount()
    {
        return ! is_null($this->total_amount);
    }

    /**
     * @return bool
     */
    public function hasItemOrInvoiceTax()
    {
        if (! $this->isCalculated()) {
            return $this->manualTotals['taxes'] !== null;
        }

        return $this->hasTax()
            || $this->hasItemTax
            || $this->shippingTaxRate !== null;
    }

    /**
     * @return bool
     */
    public function hasItemOrInvoiceDiscount()
    {
        if (! $this->isCalculated()) {
            return $this->manualTotals['discount'] !== null;
        }

        return $this->hasDiscount() || $this->hasItemDiscount;
    }

    /**
     * The invoice discount as entered: a percentage or a fixed amount.
     */
    public function getDiscountInput(): ?float
    {
        return $this->discountInput;
    }

    public function isDiscountPercentage(): bool
    {
        return $this->discountIsPercentage;
    }

    /**
     * The invoice tax as entered: a percentage or a fixed amount.
     */
    public function getTaxInput(): ?float
    {
        return $this->taxInput;
    }

    public function isTaxPercentage(): bool
    {
        return $this->taxIsPercentage;
    }

    /**
     * The tax rate of the shipping as entered, or null when shipping is untaxed.
     */
    public function getShippingTaxRate(): ?float
    {
        return $this->shippingTaxRate;
    }

    public function arePricesTaxInclusive(): bool
    {
        return $this->pricesIncludeTax;
    }

    /**
     * Whether the package calculates the figures (automatic mode) or the user gives them (manual mode).
     */
    public function isCalculated(): bool
    {
        return $this->calculatesTotals;
    }

    /**
     * The totals given with withTotals(), null where not given.
     *
     * @return array{discount: ?float, taxableAmount: ?float, taxes: ?float, shippingTax: ?float, total: ?float}
     */
    public function getManualTotals(): array
    {
        return $this->manualTotals;
    }

    public function hasManualTotals(): bool
    {
        return array_filter($this->manualTotals, fn (?float $figure): bool => $figure !== null) !== [];
    }

    /**
     * @return string
     */
    protected function getDefaultFilename(string $name)
    {
        if ($name === '') {
            return sprintf('%s_%s', $this->series, $this->getSequence());
        }

        return sprintf('%s_%s_%s', Str::snake($name), $this->series, $this->getSequence());
    }

    /**
     * @throws InvoiceException
     */
    protected function beforeRender(): void
    {
        $this->calculate();
    }

    /**
     * @return void
     *
     * @throws InvalidInvoiceException
     */
    public function validate()
    {
        if (! $this->buyer) {
            throw InvalidInvoiceException::missingBuyer();
        }

        if (! $this->seller) {
            throw InvalidInvoiceException::missingSeller();
        }

        if ($this->items->isEmpty()) {
            throw InvalidInvoiceException::missingItems();
        }

        foreach ($this->items as $item) {
            $item->validate();
        }
    }

    /**
     * Validate, then calculate every result from the inputs, or copy the user's figures in manual mode; safe to call any number of times.
     *
     * @return $this
     *
     * @throws ConflictingAdjustmentException
     * @throws InvalidInvoiceException
     */
    public function calculate()
    {
        $this->validate();

        if ($this->isCalculated()) {
            (new InvoiceCalculator)->calculate($this);

            return $this;
        }

        (new ManualTotals)->apply($this);

        return $this;
    }

    /**
     * Whether the figures add up to the cent; calculated invoices always do.
     *
     * @throws ConflictingAdjustmentException
     * @throws InvalidInvoiceException
     */
    public function totalsAddUp(): bool
    {
        $this->calculate();

        if ($this->isCalculated()) {
            return true;
        }

        return (new ManualTotals)->mismatchOf($this) === null;
    }

    /**
     * @return $this
     *
     * @throws ConflictingAdjustmentException
     * @throws InvalidInvoiceException When a figure does not add up, naming the first one.
     */
    public function ensureTotalsAddUp()
    {
        $this->calculate();

        if ($this->isCalculated()) {
            return $this;
        }

        $mismatch = (new ManualTotals)->mismatchOf($this);

        if ($mismatch !== null) {
            throw $mismatch;
        }

        return $this;
    }
}
