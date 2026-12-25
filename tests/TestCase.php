<?php

declare(strict_types=1);

namespace ArielMejiaDev\LarapexCharts\Tests;

use ArielMejiaDev\LarapexCharts\LarapexChartsServiceProvider;
use Illuminate\Support\Facades\File;
use Orchestra\Testbench\TestCase as TestbenchTestCase;

abstract class TestCase extends TestbenchTestCase
{
    /** Testbench's app lives in vendor/ and outlasts a test, so published copies would shadow the package files. */
    protected function setUp(): void
    {
        parent::setUp();
        File::deleteDirectory(resource_path('views/vendor/larapex-charts'));
        File::deleteDirectory(base_path('stubs/charts'));
        File::delete(config_path('larapex-charts.php'));
    }

    #[\Override]
    protected function getPackageProviders($app): array
    {
        return [LarapexChartsServiceProvider::class];
    }
}
