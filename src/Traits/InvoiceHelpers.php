<?php

namespace Mc0de\Invoices\Traits;

use Illuminate\Support\Str;
use Mc0de\Invoices\Calculation\InvoiceCalculator;
use Mc0de\Invoices\Contracts\PartyContract;
use Mc0de\Invoices\Exceptions\ConflictingAdjustmentException;
use Mc0de\Invoices\Exceptions\InvalidInvoiceException;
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
     * Treat every entered amount as gross: item prices, fixed discounts, fixed taxes and shipping include tax.
     *
     * @return $this
     */
    public function pricesIncludeTax(bool $include = true)
    {
        $this->pricesIncludeTax = $include;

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
     * @return string
     */
    public function getLogo()
    {
        $file = new File($this->logo);

        return 'data:'.$file->getMimeType().';base64,'.base64_encode($file->getContent());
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
     * Whether the total amount is known.
     *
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
        return $this->hasTax()
            || $this->hasItemTax
            || $this->shippingTaxRate !== null;
    }

    /**
     * @return bool
     */
    public function hasItemOrInvoiceDiscount()
    {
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
        $this->validate();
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
     * Calculate every result from the inputs; safe to call any number of times.
     *
     * @return $this
     *
     * @throws ConflictingAdjustmentException
     */
    public function calculate()
    {
        (new InvoiceCalculator)->calculate($this);

        return $this;
    }
}
