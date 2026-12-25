<?php

declare(strict_types=1);

namespace ArielMejiaDev\LarapexCharts\Tests\Unit;

use ArielMejiaDev\LarapexCharts\AreaChart;
use ArielMejiaDev\LarapexCharts\BarChart;
use ArielMejiaDev\LarapexCharts\Contracts\MustAddComplexData;
use ArielMejiaDev\LarapexCharts\DonutChart;
use ArielMejiaDev\LarapexCharts\HeatMapChart;
use ArielMejiaDev\LarapexCharts\HorizontalBar;
use ArielMejiaDev\LarapexCharts\LarapexChart;
use ArielMejiaDev\LarapexCharts\LarapexChartsServiceProvider;
use ArielMejiaDev\LarapexCharts\LineChart;
use ArielMejiaDev\LarapexCharts\PieChart;
use ArielMejiaDev\LarapexCharts\PolarAreaChart;
use ArielMejiaDev\LarapexCharts\RadarChart;
use ArielMejiaDev\LarapexCharts\RadialChart;
use ArielMejiaDev\LarapexCharts\Tests\TestCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class ChartsTest extends TestCase
{
    /** make:chart choices, in prompt order, mapped to the chart class each one builds. */
    private const array MAKE_CHART_CHOICES = [
        'Pie Chart' => PieChart::class,
        'Donut Chart' => DonutChart::class,
        'Radial Bar Chart' => RadialChart::class,
        'Polar Area Chart' => PolarAreaChart::class,
        'Line Chart' => LineChart::class,
        'Area Chart' => AreaChart::class,
        'Bar Chart' => BarChart::class,
        'Horizontal Bar Chart' => HorizontalBar::class,
        'Heatmap Chart' => HeatMapChart::class,
        'Radar Chart' => RadarChart::class,
    ];

    #[Test]
    public function it_publishes_every_registered_package_resource(): void
    {
        $this->assertSame(0, Artisan::call('vendor:publish', [
            '--provider' => LarapexChartsServiceProvider::class,
            '--force' => true,
        ]));
        $this->assertStringNotContainsString('does not exist', Artisan::output());

        $paths = LarapexChartsServiceProvider::pathsToPublish(LarapexChartsServiceProvider::class);
        $this->assertNotEmpty($paths);

        foreach ($paths as $source => $destination) {
            $this->assertTrue(File::exists($source), 'Missing publish source: '.$source);
            $this->assertTrue(File::exists($destination), 'Missing published resource: '.$destination);

            if (File::isDirectory($source)) {
                foreach (File::allFiles($source) as $file) {
                    $this->assertFileEquals($file->getPathname(), $destination.'/'.$file->getRelativePathname());
                }
            } else {
                $this->assertFileEquals($source, $destination);
            }
        }
    }

    #[Test]
    public function it_tests_larapex_charts_install_add_chart_stubs(): void
    {
        File::deleteDirectory(base_path('stubs/charts'));
        Artisan::call('vendor:publish', ['--all' => true, '--force' => true]);

        $chartTypes = collect([
            'PieChart',
            'DonutChart',
            'RadialBarChart',
            'PolarAreaChart',
            'LineChart',
            'AreaChart',
            'BarChart',
            'HorizontalBarChart',
            'HeatMapChart',
            'RadarChart',
        ]);

        $chartTypes->each(function ($chart): void {
            $this->assertFileExists(
                base_path(sprintf('stubs/charts/Default/%s.stub', $chart))
            );

            $this->assertFileExists(
                base_path(sprintf('stubs/charts/Vue/%s.stub', $chart))
            );

            $this->assertFileExists(
                base_path(sprintf('stubs/charts/Json/%s.stub', $chart))
            );
        });
    }

    #[Test]
    public function it_tests_larapex_charts_can_load_script_correctly(): void
    {
        $chart = (new LarapexChart)
            ->setTitle('Posts')
            ->setXAxis(['Jan', 'Feb', 'Mar'])
            ->setDataset([150, 120])
            ->setLabels([__('Published'), __('No Published')]);

        $this->assertEquals($chart->dataset(), $chart->script()->getData()['chart']->dataset());
    }

    #[Test]
    public function it_tests_larapex_charts_can_change_default_config_colors(): void
    {
        $chart = (new LarapexChart)->setTitle('Posts')->setXAxis(['Jan', 'Feb', 'Mar'])->setDataset([150, 120]);
        $oldColors = $chart->colors();
        $chart->setColors(['#fe9700', '#607c8a']);
        $this->assertNotSame($oldColors, $chart->colors());
    }

    #[Test]
    public function it_tests_larapex_chart_cdn_returns_a_correct_url(): void
    {
        $this->assertSame('https://cdn.jsdelivr.net/npm/apexcharts@8', (new LarapexChart)->cdn());
    }

    #[Test]
    public function it_tests_make_chart_generates_json_chart_from_package_fallback_stub(): void
    {
        $path = app_path('Charts/SalesChart.php');
        File::delete($path);
        File::deleteDirectory(base_path('stubs/charts'));

        $command = $this->artisan('make:chart', ['name' => 'SalesChart', '--json' => true]);
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsChoice('Select a chart type', 'Line Chart', array_keys(self::MAKE_CHART_CHOICES))
            ->assertExitCode(0);
        $command->run();

        $this->assertFileExists($path);
        $this->assertStringContainsString('class SalesChart', File::get($path));
        $this->assertStringContainsString('->lineChart()', File::get($path));
        $this->assertStringContainsString("->addData([40, 93, 35, 42, 18, 82], 'Physical sales')", File::get($path));
        $this->assertStringContainsString('->toJson()', File::get($path));
    }

    #[Test]
    public function it_tests_make_chart_rejects_vue_and_json_together(): void
    {
        $path = app_path('Charts/ConflictingChart.php');
        File::delete($path);

        $command = $this->artisan('make:chart', ['name' => 'ConflictingChart', '--vue' => true, '--json' => true]);
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsOutputToContain('The --vue and --json options cannot be combined.')
            ->assertExitCode(1);
        $command->run();

        $this->assertFileDoesNotExist($path);
    }

    /**
     * @return iterable<string, array{string, string, string, class-string<LarapexChart>}>
     */
    public static function generatedChartStubs(): iterable
    {
        foreach (['published', 'fallback'] as $source) {
            foreach (['Default', 'Json', 'Vue'] as $output) {
                foreach (self::MAKE_CHART_CHOICES as $choice => $chartClass) {
                    yield sprintf('%s %s %s', $source, $output, $choice) => [$source, $output, $choice, $chartClass];
                }
            }
        }
    }

    /**
     * @param  class-string<LarapexChart>  $chartClass
     */
    #[Test]
    #[DataProvider('generatedChartStubs')]
    public function it_tests_make_chart_generates_runnable_chart_classes(string $source, string $output, string $choice, string $chartClass): void
    {
        File::deleteDirectory(base_path('stubs/charts'));

        if ($source === 'published') {
            Artisan::call('vendor:publish', ['--tag' => 'larapex-charts-stubs', '--force' => true]);
            $this->assertDirectoryExists(base_path('stubs/charts/'.$output));
        }

        $className = Str::studly(sprintf('generated %s %s %s', $source, $output, $choice));
        $path = app_path(sprintf('Charts/%s.php', $className));
        File::delete($path);

        $command = $this->artisan('make:chart', [
            'name' => $className,
            '--json' => $output === 'Json',
            '--vue' => $output === 'Vue',
        ]);
        $this->assertInstanceOf(PendingCommand::class, $command);
        $command
            ->expectsChoice('Select a chart type', $choice, array_keys(self::MAKE_CHART_CHOICES))
            ->assertExitCode(0);
        $command->run();

        require_once $path;
        File::delete($path);
        $result = resolve('App\\Charts\\'.$className)->build();

        if ($output === 'Default') {
            $this->assertInstanceOf($chartClass, $result);
            $this->assertStringContainsString($result->id(), $result->script()->render());
            $type = $result->type();
            $series = $result->toScriptOptions()['series'];
        } elseif ($output === 'Json') {
            $this->assertInstanceOf(JsonResponse::class, $result);
            $payload = $result->getData(true);
            $type = $payload['options']['chart']['type'];
            $series = $payload['options']['series'];
        } else {
            $this->assertIsArray($result);
            $type = $result['type'];
            $series = $result['series'];
        }

        $this->assertSame(resolve($chartClass)->type(), $type);

        $series = json_decode(json_encode($series, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($series);
        $this->assertNotEmpty($series);

        if (! is_subclass_of($chartClass, MustAddComplexData::class)) {
            $this->assertContainsOnlyNumeric($series);

            return;
        }

        foreach ($series as $entry) {
            $this->assertIsArray($entry);
            $this->assertIsString($entry['name']);
            $this->assertNotSame('', $entry['name']);
            $this->assertIsArray($entry['data']);
            $this->assertNotEmpty($entry['data']);
            $this->assertContainsOnlyNumeric($entry['data']);
        }
    }

    #[Test]
    public function it_tests_larapex_chart_default_state(): void
    {
        $chart = new LarapexChart;

        $this->assertSame('donut', $chart->type());
        $this->assertSame('', $chart->title());
        $this->assertSame('', $chart->subtitle());
        $this->assertSame('left', $chart->subtitlePosition());
        $this->assertSame([], $chart->labels());
        $this->assertSame(500, $chart->height());
        $this->assertSame('100%', $chart->width());
        $this->assertSame(config('larapex-charts.font_family'), $chart->fontFamily());
        $this->assertSame(config('larapex-charts.font_color'), $chart->foreColor());
        $this->assertFalse($chart->stacked());
        $this->assertTrue($chart->showXAxisLabels());
        $this->assertTrue($chart->showYAxisLabels());
        $this->assertSame([
            'states' => [
                'hover' => [
                    'filter' => [
                        'type' => LarapexChart::STATE_LIGHTEN,
                    ],
                ],
                'active' => [
                    'allowMultipleDataPointsSelection' => false,
                    'filter' => [
                        'type' => LarapexChart::STATE_DARKEN,
                    ],
                ],
            ],
        ], $chart->states());
    }

    #[Test]
    public function it_tests_option_getters_return_encoded_json_for_published_views(): void
    {
        $this->assertSame('', (new LarapexChart)->dataset());
        $this->assertSame('', (new LarapexChart)->yAxis());
        $this->assertSame('', (new LarapexChart)->stroke());
        $this->assertSame('true', (new LarapexChart)->showLegend());

        $chart = (new LarapexChart)
            ->setFontFamily('Inter, sans-serif')
            ->setFontColor('#101010')
            ->setTitle('Revenue')
            ->setSubtitle('Quarterly', 'right')
            ->setHeight(360)
            ->setWidth('75%')
            ->setMonochromeColor('#abcdef')
            ->setHorizontal(true)
            ->setXAxis(['2024-01-01', '2024-02-01'], 'datetime')
            ->setYAxis(10, 20)
            ->setGrid('#111111', 0.5, 3)
            ->setMarkers([], 6, 9)
            ->setStroke(4)
            ->setToolbar(true, false)
            ->setDataLabels(true)
            ->setSparkline(true)
            ->setStacked(true)
            ->setShowLegend(false)
            ->setShowXAxisLabels(false)
            ->setShowYAxisLabels(false)
            ->setStatesHover(LarapexChart::STATE_NONE)
            ->setStatesActive(LarapexChart::STATE_LIGHTEN, true);

        $this->assertSame('Inter, sans-serif', $chart->fontFamily());
        $this->assertSame('#101010', $chart->foreColor());
        $this->assertSame('Revenue', $chart->title());
        $this->assertSame('Quarterly', $chart->subtitle());
        $this->assertSame('right', $chart->subtitlePosition());
        $this->assertSame(360, $chart->height());
        $this->assertSame('75%', $chart->width());
        $this->assertSame(['#abcdef'], json_decode($chart->colors(), true));
        $this->assertSame(['horizontal' => true], json_decode($chart->horizontal(), true));
        $this->assertSame([
            'type' => 'datetime',
            'categories' => ['2024-01-01', '2024-02-01'],
            'labels' => ['show' => false],
        ], json_decode($chart->xAxis(), true));
        $this->assertSame(
            ['min' => 10, 'max' => 20, 'show' => true, 'labels' => ['show' => false]],
            json_decode($chart->yAxis(), true),
        );
        $this->assertSame([
            'show' => true,
            'strokeDashArray' => 3,
            'row' => [
                'colors' => ['#111111', 'transparent'],
                'opacity' => 0.5,
            ],
        ], json_decode($chart->grid(), true));
        $this->assertSame([
            'size' => 6,
            'strokeColors' => '#fff',
            'strokeWidth' => 3,
            'hover' => ['size' => 9],
        ], json_decode($chart->markers(), true));
        $this->assertSame([
            'show' => true,
            'width' => 4,
            'curve' => 'straight',
        ], json_decode($chart->stroke(), true));
        $this->assertSame(['show' => true], json_decode($chart->toolbar(), true));
        $this->assertSame(['enabled' => false], json_decode($chart->zoom(), true));
        $this->assertSame(['enabled' => true], json_decode($chart->dataLabels(), true));
        $this->assertSame(['enabled' => true], json_decode($chart->sparkline(), true));
        $this->assertTrue($chart->stacked());
        $this->assertSame('false', $chart->showLegend());
        $this->assertFalse($chart->showXAxisLabels());
        $this->assertFalse($chart->showYAxisLabels());
        $this->assertSame([
            'states' => [
                'hover' => [
                    'filter' => [
                        'type' => LarapexChart::STATE_NONE,
                    ],
                ],
                'active' => [
                    'allowMultipleDataPointsSelection' => true,
                    'filter' => [
                        'type' => LarapexChart::STATE_LIGHTEN,
                    ],
                ],
            ],
        ], $chart->states());
    }

    #[Test]
    public function it_tests_simple_chart_add_data_replaces_dataset_with_flat_series(): void
    {
        $chart = (new LarapexChart)->pieChart()
            ->setDataset([1, 2, 3])
            ->addData([10, 20, 30]);

        $this->assertSame([10, 20, 30], $chart->toScriptOptions()['series']);
    }

    #[Test]
    public function it_tests_complex_chart_add_data_appends_named_series(): void
    {
        $chart = (new LarapexChart)->lineChart()
            ->addData([10, 20], 'Users')
            ->addData([30, 40]);

        $this->assertSame([
            [
                'name' => 'Users',
                'data' => [10, 20],
            ],
            [
                'name' => '',
                'data' => [30, 40],
            ],
        ], $chart->toScriptOptions()['series']);
    }

    #[Test]
    public function it_tests_horizontal_bar_factory_sets_bar_type_and_horizontal_option(): void
    {
        $chart = (new LarapexChart)->horizontalBarChart();

        $this->assertSame('bar', $chart->type());
        $this->assertSame(['horizontal' => true], $chart->toScriptOptions()['plotOptions']['bar']);
    }

    #[Test]
    public function it_tests_transform_labels_filters_empty_string_values(): void
    {
        $chart = new LarapexChart;

        $this->assertSame('["\"Jan\",\"Mar\""]', $chart->transformLabels(['Jan', '', null, 'Mar', 0, false]));
    }

    #[Test]
    public function it_tests_set_options_replaces_nested_default_values(): void
    {
        $chart = (new LarapexChart)->setOptions([
            'chart' => [
                'height' => 240,
            ],
            'title' => [
                'text' => 'Overridden',
            ],
            'colors' => ['#abc'],
        ]);

        $options = $chart->getOptions();

        $this->assertSame(240, $options['chart']['height']);
        $this->assertSame('donut', $options['chart']['type']);
        $this->assertSame('Overridden', $options['title']['text']);
        $this->assertSame(['#abc'], $options['colors']);
    }

    #[Test]
    public function it_tests_blade_views_render_a_container_and_mount_the_chart_in_it(): void
    {
        $chart = (new LarapexChart)->lineChart()->addData([1, 2], 'Users');
        $chart->id = '1.sales"';

        $this->assertSame('<div id="1.sales&quot;"></div>', trim($chart->container()->render()));

        $script = (string) preg_replace('/\s+/', ' ', $chart->script()->render());
        $this->assertStringContainsString('new ApexCharts( document.getElementById(\'1.sales\\u0022\'), options );', $script);
        $this->assertStringContainsString('chart.render();', $script);
    }

    #[Test]
    public function it_tests_make_chart_prefers_the_published_stub(): void
    {
        $path = app_path('Charts/CustomChart.php');
        File::delete($path);
        Artisan::call('vendor:publish', ['--tag' => 'larapex-charts-stubs', '--force' => true]);
        File::append(base_path('stubs/charts/Default/LineChart.stub'), '// customized');

        $command = $this->artisan('make:chart', ['name' => 'CustomChart']);
        $this->assertInstanceOf(PendingCommand::class, $command);
        $command->expectsChoice('Select a chart type', 'Line Chart', array_keys(self::MAKE_CHART_CHOICES))->assertExitCode(0);
        $command->run();

        $this->assertStringContainsString('// customized', File::get($path));
        File::delete($path);
        File::deleteDirectory(base_path('stubs/charts'));
    }

    #[Test]
    public function it_tests_data_from_queries_and_filtered_collections_reaches_the_browser_as_lists(): void
    {
        $simple = (new LarapexChart)->pieChart()
            ->addData([1 => '10', 3 => '2.5', 4 => null])
            ->setLabels([1 => 'a', 3 => null, 4 => '0'])
            ->setColors([2 => '#111111'])
            ->getOptions();

        $this->assertSame([10, 2.5, 0], $simple['series']);
        $this->assertSame(['a', '', '0'], $simple['labels']);
        $this->assertSame(['#111111'], $simple['colors']);

        $series = (new LarapexChart)->lineChart()
            ->addData([1 => 5, 3 => null, 4 => ['x' => 1, 'y' => 2]], null)
            ->setXAxis([1 => 'Jan', 3 => null])
            ->setMarkers([1 => '#222222'])
            ->setStroke(2, [1 => '#333333'])
            ->getOptions();

        $this->assertSame([['name' => '', 'data' => [5, null, ['x' => 1, 'y' => 2]]]], $series['series']);
        $this->assertSame(['Jan', ''], $series['xaxis']['categories']);
        $this->assertSame(['#222222'], $series['markers']['colors']);
        $this->assertSame(['#333333'], $series['stroke']['colors']);
    }

    #[Test]
    public function it_tests_omitted_arguments_leave_the_choice_to_apexcharts(): void
    {
        $options = (new LarapexChart)->lineChart()->setYAxis(0, 100000)->setMarkers()->setStroke(3)->getOptions();

        $this->assertArrayNotHasKey('tickAmount', $options['yaxis']);
        $this->assertArrayNotHasKey('colors', $options['markers']);
        $this->assertArrayNotHasKey('colors', $options['stroke']);
        $this->assertSame([], $options['series']);
    }

    #[Test]
    public function it_tests_set_options_calls_accumulate_and_empty_arrays_keep_option_objects(): void
    {
        $options = (new LarapexChart)->lineChart()
            ->setOptions(['tooltip' => ['enabled' => false], 'colors' => ['#111111', '#222222']])
            ->setOptions(['xaxis' => [], 'annotations' => [], 'colors' => ['#333333'], 'tooltip' => ['shared' => true]])
            ->getOptions();

        $this->assertSame(['enabled' => false, 'shared' => true], $options['tooltip']);
        $this->assertSame(['#333333'], $options['colors']);
        $this->assertArrayHasKey('labels', $options['xaxis']);
        $this->assertArrayNotHasKey('annotations', $options);
    }

    #[Test]
    public function it_tests_invalid_utf8_is_substituted_in_json(): void
    {
        $this->assertStringContainsString('\ufffd', (string) (new LarapexChart)->lineChart()->setTitle("\xB1")->toJson()->getContent());
    }
}
