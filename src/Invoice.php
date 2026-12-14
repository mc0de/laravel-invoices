<?php

namespace Mc0de\Invoices;

use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Conditionable;
use Mc0de\Invoices\Classes\InvoiceItem;
use Mc0de\Invoices\Classes\Party;
use Mc0de\Invoices\Contracts\PartyContract;
use Mc0de\Invoices\Traits\CurrencyFormatter;
use Mc0de\Invoices\Traits\DateFormatter;
use Mc0de\Invoices\Traits\InvoiceHelpers;
use Mc0de\Invoices\Traits\SavesFiles;
use Mc0de\Invoices\Traits\SerialNumberFormatter;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * @phpstan-consistent-constructor
 *
 * Class Invoices.
 */
class Invoice
{
    use Conditionable;
    use CurrencyFormatter;
    use DateFormatter;
    use InvoiceHelpers;
    use SavesFiles;
    use SerialNumberFormatter;

    public const TABLE_COLUMNS = 4;

    /**
     * @var string
     */
    public $name;

    /**
     * @var PartyContract|null
     */
    public $seller;

    /**
     * @var PartyContract|null
     */
    public $buyer;

    /**
     * @var Collection<int, InvoiceItem>
     */
    public $items;

    /**
     * @var string
     */
    public $template;

    /**
     * @var string
     */
    public $notes;

    /**
     * @var string
     */
    public $status;

    /**
     * @var string
     */
    public $logo;

    /**
     * Calculated discount: the invoice discount, or the sum of item discounts.
     *
     * @var float|null
     */
    public $total_discount;

    /**
     * Invoice-level tax rate on items, when the tax was given as a percentage.
     *
     * @var float|null
     */
    public $tax_rate;

    /**
     * Calculated amount the invoice-level tax applies to.
     *
     * @var float|null
     */
    public $taxable_amount;

    /**
     * @var float|null
     */
    public $shipping_amount;

    /**
     * Calculated taxes: the invoice tax, or the sum of item taxes.
     *
     * @var float|null
     */
    public $total_taxes;

    /**
     * @var float|null
     */
    public $total_amount;

    /**
     * @var bool
     */
    public $hasItemUnits = false;

    /**
     * @var bool
     */
    public $hasItemDiscount = false;

    /**
     * @var bool
     */
    public $hasItemTax = false;

    /**
     * Number of columns in the items table.
     *
     * @var int
     */
    public $table_columns;

    /**
     * @var \Barryvdh\DomPDF\PDF|null
     */
    public $pdf;

    /**
     * @var string
     */
    public $output;

    /**
     * @var mixed
     */
    protected $userDefinedData;

    /**
     * @var array<string, string>
     */
    protected array $paperOptions;

    /**
     * @var array<string, mixed>
     */
    protected $options;

    /**
     * Invoice constructor.
     *
     * @param  string  $name
     *
     * @throws BindingResolutionException
     */
    public function __construct($name = '')
    {
        // Invoice
        $this->name = $name ?: __('invoices::invoice.invoice');
        $this->seller = app()->make(config('invoices.seller.class'));
        $this->items = Collection::make([]);
        $this->template = 'default';

        // Date
        $this->date = Carbon::now();
        $this->date_format = config('invoices.date.format');
        $this->pay_until_days = config('invoices.date.pay_until_days');

        // Serial Number
        $this->series = config('invoices.serial_number.series');
        $this->sequence_padding = config('invoices.serial_number.sequence_padding');
        $this->delimiter = config('invoices.serial_number.delimiter');
        $this->serial_number_format = config('invoices.serial_number.format');
        $this->sequence(config('invoices.serial_number.sequence'));

        // Currency
        $this->currency_code = config('invoices.currency.code');
        $this->currency_fraction = config('invoices.currency.fraction');
        $this->currency_symbol = config('invoices.currency.symbol');
        $this->currency_decimals = config('invoices.currency.decimals');
        $this->currency_decimal_point = config('invoices.currency.decimal_point');
        $this->currency_thousands_separator = config('invoices.currency.thousands_separator');
        $this->currency_format = config('invoices.currency.format');

        // Paper
        $this->paperOptions = config('invoices.paper');

        // DomPDF options
        $this->options = array_merge(app('dompdf.options'), config('invoices.dompdf_options') ?? ['enable_php' => true]);

        $this->disk = config('invoices.disk');
        $this->pricesIncludeTax = (bool) config('invoices.prices_include_tax', false);
        $this->table_columns = static::TABLE_COLUMNS;
    }

    /**
     * @param  string  $name
     * @return Invoice
     *
     * @throws BindingResolutionException
     */
    public static function make($name = '')
    {
        return new static($name);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return Party
     */
    public static function makeParty(array $attributes = [])
    {
        return new Party($attributes);
    }

    /**
     * @return InvoiceItem
     */
    public static function makeItem(string $title = '')
    {
        return (new InvoiceItem)->title($title);
    }

    /**
     * @return $this
     */
    public function addItem(InvoiceItem $item)
    {
        $this->items->push($item);

        return $this;
    }

    /**
     * @param  iterable<InvoiceItem>  $items
     * @return $this
     */
    public function addItems($items)
    {
        foreach ($items as $item) {
            $this->addItem($item);
        }

        return $this;
    }

    /**
     * @return $this
     *
     * @throws Exception
     */
    public function render()
    {
        $html = $this->toHtml()->render();

        $this->pdf = PDF::setOptions($this->options)
            ->setPaper($this->paperOptions['size'], $this->paperOptions['orientation'])
            ->loadHtml($html);
        $this->output = $this->pdf->output();

        return $this;
    }

    /**
     * @return \Illuminate\Contracts\View\View
     *
     * @throws Exception
     */
    public function toHtml()
    {
        $this->beforeRender();

        /** @var view-string $template */
        $template = sprintf('invoices::templates.%s', $this->template);

        return View::make($template, ['invoice' => $this]);
    }

    /**
     * @return Response
     *
     * @throws Exception
     */
    public function stream()
    {
        return $this->pdfResponse(HeaderUtils::DISPOSITION_INLINE);
    }

    /**
     * @return Response
     *
     * @throws Exception
     */
    public function download()
    {
        return $this->pdfResponse(HeaderUtils::DISPOSITION_ATTACHMENT, true);
    }

    /**
     * @param  HeaderUtils::DISPOSITION_*  $disposition
     *
     * @throws Exception
     */
    protected function pdfResponse(string $disposition, bool $withLength = false): Response
    {
        $this->render();

        $filename = $this->getFilename();
        $asciiFallback = str_replace(['"', '/', '\\', '%'], '', Str::ascii($filename));

        $headers = [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition($disposition, $filename, $asciiFallback),
        ];

        if ($withLength) {
            $headers['Content-Length'] = strlen($this->output);
        }

        return new Response($this->output, Response::HTTP_OK, $headers);
    }
}
