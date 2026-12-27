<?php

declare(strict_types=1);

namespace ArielMejiaDev\LarapexCharts;

use ArielMejiaDev\LarapexCharts\Console\ChartMakeCommand;
use Illuminate\Support\ServiceProvider;

class LarapexChartsServiceProvider extends ServiceProvider
{
    #[\Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/larapex-charts.php', 'larapex-charts');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../stubs/resources/views', 'larapex-charts');

        $this->commands([ChartMakeCommand::class]);

        $this->publishes([__DIR__.'/../stubs/public' => public_path('vendor/larapex-charts')], 'larapex-charts-apexcharts-script');
        $this->publishes([__DIR__.'/../stubs/resources/views' => resource_path('views/vendor/larapex-charts')], 'larapex-charts-views');
        $this->publishes([__DIR__.'/../config/larapex-charts.php' => config_path('larapex-charts.php')], 'larapex-charts-config');
        $this->publishes([__DIR__.'/stubs/charts' => base_path('stubs/charts')], 'larapex-charts-stubs');
    }
}
