<?php

namespace Mc0de\Invoices\Classes;

use Mc0de\Invoices\Contracts\PartyContract;

/**
 * Class Party
 */
#[\AllowDynamicProperties]
class Party implements PartyContract
{
    /**
     * @var array<string, mixed>
     */
    public $custom_fields;

    /**
     * Party constructor.
     *
     * @param  iterable<string, mixed>  $properties
     */
    public function __construct($properties)
    {
        $this->custom_fields = [];

        foreach ($properties as $property => $value) {
            $this->{$property} = $value;
        }
    }

    /**
     * @param  string  $key
     * @return mixed|null
     */
    public function __get($key)
    {
        return $this->{$key} ?? null;
    }
}
