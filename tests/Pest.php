<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Tests are bound to PHPUnit\Framework\TestCase by default. Bind tests that
| need a booted Laravel application to an Orchestra Testbench test case
| with pest()->extend(...)->in('...').
|
*/

use Mc0de\Invoices\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');
