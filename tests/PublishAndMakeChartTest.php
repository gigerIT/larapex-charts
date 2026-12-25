<?php

declare(strict_types=1);

namespace ArielMejiaDev\LarapexCharts\Tests;

use ArielMejiaDev\LarapexCharts\Chart;
use ArielMejiaDev\LarapexCharts\LarapexChart;
use ArielMejiaDev\LarapexCharts\LarapexChartsServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;

final class PublishAndMakeChartTest extends TestCase
{
    #[Test]
    public function every_registered_resource_is_published(): void
    {
        Artisan::call('vendor:publish', ['--provider' => LarapexChartsServiceProvider::class, '--force' => true]);

        $paths = LarapexChartsServiceProvider::pathsToPublish(LarapexChartsServiceProvider::class);
        $this->assertCount(4, $paths);

        foreach ($paths as $source => $destination) {
            foreach (File::isDirectory($source) ? File::allFiles($source) : [] as $file) {
                $this->assertFileEquals($file->getPathname(), $destination.'/'.$file->getRelativePathname());
            }

            if (File::isFile($source)) {
                $this->assertFileEquals($source, $destination);
            }
        }
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function generatedCharts(): iterable
    {
        foreach (ChartOutputTest::factories() as $factory => $_) {
            foreach (['', '--json', '--vue'] as $output) {
                yield trim($factory.' '.$output) => [$factory, $output];
            }
        }
    }

    #[Test]
    #[DataProvider('generatedCharts')]
    public function make_chart_generates_a_class_that_builds_the_chosen_chart(string $factory, string $output): void
    {
        $class = 'Generated'.ucfirst($factory).ucfirst(trim($output, '-'));
        $path = app_path(sprintf('Charts/%s.php', $class));
        File::delete($path);

        $this->assertSame(0, Artisan::call(trim(sprintf('make:chart %s --type=%s %s', $class, $factory, $output))));

        require_once $path;
        File::delete($path);
        $result = resolve('App\\Charts\\'.$class)->build();
        $expected = LarapexChart::{$factory}();

        if ($output === '--json') {
            $this->assertInstanceOf(JsonResponse::class, $result);
            $options = $result->getData(true)['options'];
        } elseif ($output === '--vue') {
            $this->assertIsArray($result);
            $options = [...$result['options'], 'series' => $result['series']];
        } else {
            $this->assertInstanceOf(Chart::class, $result);
            $this->assertSame($expected::class, $result::class);
            $options = $result->options();
        }

        $this->assertSame($expected->options()['chart']['type'], $options['chart']['type']);
        $this->assertSame($expected->options()['plotOptions'], $options['plotOptions']);
        $this->assertNotEmpty($options['series']);
    }

    #[Test]
    public function make_chart_asks_for_the_type_and_prefers_the_published_stub(): void
    {
        $path = app_path('Charts/PromptedChart.php');
        File::delete($path);
        Artisan::call('vendor:publish', ['--tag' => 'larapex-charts-stubs']);
        File::append(base_path('stubs/charts/series.stub'), '// customized');

        $command = $this->artisan('make:chart', ['name' => 'PromptedChart']);
        $this->assertInstanceOf(PendingCommand::class, $command);
        $command->expectsChoice('Select a chart type', 'lineChart', array_keys([...ChartOutputTest::factories()]))->assertExitCode(0);
        $command->run();

        $this->assertStringContainsString('LarapexChart::lineChart()', File::get($path));
        $this->assertStringContainsString('// customized', File::get($path));
        File::delete($path);
    }

    #[Test]
    #[TestWith(['--type=lineChart --vue --json', 'cannot be combined'])]
    #[TestWith(['--type=line', 'Pass --type with one of: pieChart, '])]
    #[TestWith(['--no-interaction', 'Pass --type with one of: pieChart, '])]
    public function make_chart_rejects_invalid_options(string $options, string $message): void
    {
        $this->assertSame(1, Artisan::call('make:chart RejectedChart '.$options));
        $this->assertStringContainsString($message, Artisan::output());
        $this->assertFileDoesNotExist(app_path('Charts/RejectedChart.php'));
    }

    #[Test]
    public function make_chart_rejects_stub_customizations_from_before_version_11(): void
    {
        File::ensureDirectoryExists(base_path('stubs/charts/Vue'));

        $this->assertSame(1, Artisan::call('make:chart RejectedChart --type=lineChart'));
        $this->assertStringContainsString('stubs/charts/Vue is no longer used', Artisan::output());
    }
}
