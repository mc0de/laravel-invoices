<?php

namespace Mc0de\Invoices\Traits;

/**
 * Trait SerialNumberFormatter.
 */
trait SerialNumberFormatter
{
    /**
     * @var string
     */
    public $series;

    /**
     * @var int
     */
    protected $sequenceNumber;

    /**
     * @var int
     */
    public $sequence_padding;

    /**
     * @var string
     */
    public $delimiter;

    /**
     * @var string
     */
    public $serial_number_format;

    /**
     * @return $this
     */
    public function series(string $series)
    {
        $this->series = $series;

        return $this;
    }

    /**
     * @return $this
     */
    public function sequence(int $sequence)
    {
        $this->sequenceNumber = $sequence;

        return $this;
    }

    /**
     * The sequence number, zero padded to the sequence padding.
     */
    public function getSequence(): string
    {
        return str_pad((string) $this->sequenceNumber, $this->sequence_padding, '0', STR_PAD_LEFT);
    }

    /**
     * @return $this
     */
    public function delimiter(string $delimiter)
    {
        $this->delimiter = $delimiter;

        return $this;
    }

    /**
     * @return $this
     */
    public function sequencePadding(int $value)
    {
        $this->sequence_padding = $value;

        return $this;
    }

    /**
     * @return $this
     */
    public function serialNumberFormat(string $format)
    {
        $this->serial_number_format = $format;

        return $this;
    }

    /**
     * @return string
     */
    public function getSerialNumber()
    {
        return strtr($this->serial_number_format, [
            '{SERIES}' => $this->series,
            '{DELIMITER}' => $this->delimiter,
            '{SEQUENCE}' => $this->getSequence(),
        ]);
    }
}
