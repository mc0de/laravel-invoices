<?php

namespace Mc0de\Invoices\Tests;

use Barryvdh\DomPDF\ServiceProvider as DomPdfServiceProvider;
use Illuminate\Foundation\Application;
use Mc0de\Invoices\InvoiceServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [DomPdfServiceProvider::class, InvoiceServiceProvider::class];
    }
}
