<?php

namespace Mc0de\Invoices\Classes;

use Illuminate\Support\Traits\Conditionable;
use Mc0de\Invoices\Exceptions\ConflictingAdjustmentException;
use Mc0de\Invoices\Exceptions\InvalidInvoiceException;

/**
 * Class InvoiceItem
 */
class InvoiceItem
{
    use Conditionable;

    /**
     * @var string|null
     */
    public $title;

    /**
     * @var string|bool
     */
    public $description = false;

    /**
     * @var string|null
     */
    public $units;

    /**
     * @var float
     */
    public $quantity;

    /**
     * @var float|null
     */
    public $price_per_unit;

    /**
     * Calculated item total (after the item discount, tax included).
     *
     * @var float|null
     */
    public $sub_total_price;

    /**
     * Calculated item discount.
     *
     * @var float
     */
    public $discount;

    /**
     * Calculated item tax.
     *
     * @var float
     */
    public $tax;

    /**
     * Calculated share of the invoice-level discount.
     *
     * @var float
     */
    public $discount_share = 0.0;

    protected ?float $discountInput = null;

    protected bool $discountIsPercentage = false;

    protected ?float $taxInput = null;

    protected bool $taxIsPercentage = false;

    protected ?float $totalInput = null;

    /**
     * InvoiceItem constructor.
     */
    public function __construct()
    {
        $this->quantity = 1.0;
        $this->discount = 0.0;
        $this->tax = 0.0;
    }

    /**
     * @param  string  $title
     * @return self
     */
    public static function make($title)
    {
        return (new self)->title($title);
    }

    /**
     * @return $this
     */
    public function title(string $title)
    {
        $this->title = $title;

        return $this;
    }

    /**
     * @return $this
     */
    public function description(string $description)
    {
        $this->description = $description;

        return $this;
    }

    /**
     * @return $this
     */
    public function units(string $units)
    {
        $this->units = $units;

        return $this;
    }

    /**
     * @return $this
     */
    public function quantity(float $quantity)
    {
        $this->quantity = $quantity;

        return $this;
    }

    /**
     * @return $this
     */
    public function pricePerUnit(float $price)
    {
        $this->price_per_unit = $price;

        return $this;
    }

    /**
     * @return $this
     *
     * @throws ConflictingAdjustmentException
     */
    public function discount(float $amount, bool $byPercent = false)
    {
        if ($this->hasDiscount()) {
            throw ConflictingAdjustmentException::discountSetTwice('InvoiceItem');
        }

        $this->discountInput = $amount;
        $this->discountIsPercentage = $byPercent;

        return $this;
    }

    /**
     * @return $this
     *
     * @throws ConflictingAdjustmentException
     */
    public function tax(float $amount, bool $byPercent = false)
    {
        if ($this->hasTax()) {
            throw ConflictingAdjustmentException::taxSetTwice('InvoiceItem');
        }

        $this->taxInput = $amount;
        $this->taxIsPercentage = $byPercent;

        return $this;
    }

    /**
     * @return $this
     *
     * @throws ConflictingAdjustmentException
     */
    public function discountByPercent(float $amount)
    {
        $this->discount($amount, true);

        return $this;
    }

    /**
     * @return $this
     *
     * @throws ConflictingAdjustmentException
     */
    public function taxByPercent(float $amount)
    {
        $this->tax($amount, true);

        return $this;
    }

    /**
     * A fixed discount amount; the same as discount($amount).
     *
     * @return $this
     *
     * @throws ConflictingAdjustmentException
     */
    public function discountAmount(float $amount)
    {
        $this->discount($amount);

        return $this;
    }

    /**
     * A fixed tax amount; the same as tax($amount).
     *
     * @return $this
     *
     * @throws ConflictingAdjustmentException
     */
    public function taxAmount(float $amount)
    {
        $this->tax($amount);

        return $this;
    }

    /**
     * The item total, for invoices without calculations.
     *
     * @return $this
     */
    public function total(float $total)
    {
        $this->totalInput = $total;

        return $this;
    }

    /**
     * @return bool
     */
    public function hasUnits()
    {
        return ! is_null($this->units);
    }

    /**
     * @return bool
     */
    public function hasDiscount()
    {
        return $this->discountInput !== null;
    }

    /**
     * @return bool
     */
    public function hasTax()
    {
        return $this->taxInput !== null;
    }

    /**
     * The discount as entered: a percentage or a fixed amount.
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
     * The tax as entered: a percentage or a fixed amount.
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
     * The item total as entered, for invoices without calculations.
     */
    public function getTotalInput(): ?float
    {
        return $this->totalInput;
    }

    /**
     * @return void
     *
     * @throws InvalidInvoiceException
     */
    public function validate()
    {
        if (is_null($this->title)) {
            throw InvalidInvoiceException::missingItemTitle();
        }

        if (is_null($this->price_per_unit)) {
            throw InvalidInvoiceException::missingItemPrice($this->title);
        }
    }
}
