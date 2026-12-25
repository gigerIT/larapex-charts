<?php

declare(strict_types=1);

namespace ArielMejiaDev\LarapexCharts\Tests;

use ArielMejiaDev\LarapexCharts\Chart;
use ArielMejiaDev\LarapexCharts\LarapexChart;
use ArielMejiaDev\LarapexCharts\SeriesChart;
use ArielMejiaDev\LarapexCharts\SimpleChart;
use Illuminate\Support\Js;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TypeError;

final class ChartOutputTest extends TestCase
{
    /**
     * @return iterable<string, array{callable(): Chart, class-string<Chart>, string, bool}>
     */
    public static function factories(): iterable
    {
        yield 'pieChart' => [LarapexChart::pieChart(...), SimpleChart::class, 'pie', false];
        yield 'donutChart' => [LarapexChart::donutChart(...), SimpleChart::class, 'donut', false];
        yield 'radialChart' => [LarapexChart::radialChart(...), SimpleChart::class, 'radialBar', false];
        yield 'polarAreaChart' => [LarapexChart::polarAreaChart(...), SimpleChart::class, 'polarArea', false];
        yield 'lineChart' => [LarapexChart::lineChart(...), SeriesChart::class, 'line', false];
        yield 'areaChart' => [LarapexChart::areaChart(...), SeriesChart::class, 'area', false];
        yield 'barChart' => [LarapexChart::barChart(...), SeriesChart::class, 'bar', false];
        yield 'horizontalBarChart' => [LarapexChart::horizontalBarChart(...), SeriesChart::class, 'bar', true];
        yield 'heatMapChart' => [LarapexChart::heatMapChart(...), SeriesChart::class, 'heatmap', false];
        yield 'radarChart' => [LarapexChart::radarChart(...), SeriesChart::class, 'radar', false];
    }

    /**
     * @param  callable(): Chart  $factory
     * @param  class-string<Chart>  $class
     */
    #[Test]
    #[DataProvider('factories')]
    public function each_factory_returns_its_chart_class_with_default_options(callable $factory, string $class, string $type, bool $horizontal): void
    {
        $chart = $factory();

        $this->assertInstanceOf($class, $chart);
        $this->assertEquals([
            'chart' => [
                'id' => $chart->id,
                'type' => $type,
                'height' => 500,
                'width' => '100%',
                'toolbar' => ['show' => false],
                'zoom' => ['enabled' => true],
                'fontFamily' => 'Helvetica, Arial, sans-serif',
                'sparkline' => ['enabled' => false],
                'stacked' => false,
                'foreColor' => '#373d3f',
            ],
            'plotOptions' => ['bar' => ['horizontal' => $horizontal]],
            'colors' => config('larapex-charts.colors'),
            'series' => [],
            'dataLabels' => ['enabled' => false],
            'theme' => ['mode' => 'light'],
            'title' => ['text' => ''],
            'subtitle' => ['text' => '', 'align' => 'left'],
            'xaxis' => ['type' => 'category', 'categories' => [], 'labels' => ['show' => true]],
            'yaxis' => ['labels' => ['show' => true]],
            'grid' => ['show' => false],
            'markers' => ['show' => false],
            'legend' => ['show' => true],
            'states' => [
                'hover' => ['filter' => ['type' => 'lighten']],
                'active' => ['allowMultipleDataPointsSelection' => false, 'filter' => ['type' => 'darken']],
            ],
        ], $chart->options());
    }

    /**
     * Its declared type makes `composer test:types` fail when a setter widens the chart's type,
     * which would break the build() return types make:chart generates.
     */
    private function seriesChartThroughEverySetter(): SeriesChart
    {
        return LarapexChart::barChart()
            ->setTitle('Revenue')
            ->setSubtitle('Quarterly', 'right')
            ->setHeight(320)
            ->setWidth(640)
            ->setStacked()
            ->setColors(['#111111', '#222222'])
            ->setXAxis(['2026-01-01', '2026-02-01'], 'datetime')
            ->setYAxis(0, 100, 5, false)
            ->setShowXAxisLabels(false)
            ->setShowYAxisLabels(false)
            ->setGrid('#eeeeee', 0.3, 2)
            ->setMarkers(['#444444'], 6, 9)
            ->setStroke(2, ['#333333'], 'smooth')
            ->setToolbar(true, zoom: false)
            ->setDataLabels()
            ->setTheme('dark')
            ->setFontFamily('Inter, sans-serif')
            ->setFontColor('#101010')
            ->setSparkline()
            ->setShowLegend(false)
            ->setStatesHover(LarapexChart::STATE_NONE)
            ->setStatesActive(LarapexChart::STATE_LIGHTEN, true)
            ->addData([10, 20], 'Revenue')
            ->addData([30, null], 'Costs')
            ->setOptions([]);
    }

    #[Test]
    public function every_setter_reaches_the_options(): void
    {
        $chart = $this->seriesChartThroughEverySetter();

        $this->assertEquals([
            'chart' => [
                'id' => $chart->id,
                'type' => 'bar',
                'height' => 320,
                'width' => '640',
                'toolbar' => ['show' => true],
                'zoom' => ['enabled' => false],
                'fontFamily' => 'Inter, sans-serif',
                'sparkline' => ['enabled' => true],
                'stacked' => true,
                'foreColor' => '#101010',
            ],
            'plotOptions' => ['bar' => ['horizontal' => false]],
            'colors' => ['#111111', '#222222'],
            'series' => [['name' => 'Revenue', 'data' => [10, 20]], ['name' => 'Costs', 'data' => [30, null]]],
            'dataLabels' => ['enabled' => true],
            'theme' => ['mode' => 'dark'],
            'title' => ['text' => 'Revenue'],
            'subtitle' => ['text' => 'Quarterly', 'align' => 'right'],
            'xaxis' => ['type' => 'datetime', 'categories' => ['2026-01-01', '2026-02-01'], 'labels' => ['show' => false]],
            'yaxis' => ['min' => 0, 'max' => 100, 'tickAmount' => 5, 'show' => false, 'labels' => ['show' => false]],
            'grid' => ['show' => true, 'strokeDashArray' => 2, 'row' => ['colors' => ['#eeeeee', 'transparent'], 'opacity' => 0.3]],
            'markers' => ['size' => 6, 'colors' => ['#444444'], 'strokeColors' => '#fff', 'strokeWidth' => 3, 'hover' => ['size' => 9]],
            'legend' => ['show' => false],
            'states' => [
                'hover' => ['filter' => ['type' => 'none']],
                'active' => ['allowMultipleDataPointsSelection' => true, 'filter' => ['type' => 'lighten']],
            ],
            'stroke' => ['show' => true, 'width' => 2, 'colors' => ['#333333'], 'curve' => 'smooth'],
        ], $chart->options());
    }

    #[Test]
    public function axis_label_flags_survive_later_axis_setters(): void
    {
        $options = LarapexChart::lineChart()
            ->setShowXAxisLabels(false)
            ->setShowYAxisLabels(false)
            ->setXAxis(['Jan'])
            ->setYAxis(0, 10)
            ->options();

        $this->assertEquals(['type' => 'category', 'categories' => ['Jan'], 'labels' => ['show' => false]], $options['xaxis']);
        $this->assertEquals(['min' => 0, 'max' => 10, 'show' => true, 'labels' => ['show' => false]], $options['yaxis']);
    }

    #[Test]
    public function omitted_arguments_leave_the_choice_to_apexcharts_and_drop_earlier_values(): void
    {
        $options = $this->seriesChartThroughEverySetter()->setYAxis(0, 100000)->setMarkers()->setStroke(3)->options();

        $this->assertArrayNotHasKey('tickAmount', $options['yaxis']);
        $this->assertArrayNotHasKey('colors', $options['markers']);
        $this->assertArrayNotHasKey('colors', $options['stroke']);
    }

    #[Test]
    public function data_from_queries_and_filtered_collections_reaches_the_browser_as_lists(): void
    {
        $simple = LarapexChart::pieChart()
            ->addData([99])
            ->addData([1 => '10', 3 => '2.5', 4 => null])
            ->setLabels([1 => 'a', 3 => null, 4 => '0'])
            ->setColors([2 => '#111111'])
            ->options();

        $this->assertSame([10, 2.5, 0], $simple['series']);
        $this->assertSame(['a', '', '0'], $simple['labels']);
        $this->assertSame(['#111111'], $simple['colors']);

        $series = LarapexChart::lineChart()
            ->addData([1 => 5, 3 => null, 4 => ['x' => 1, 'y' => 2]], null)
            ->setXAxis([1 => 'Jan', 3 => null])
            ->setMarkers([1 => '#222222'])
            ->setStroke(2, [1 => '#333333'])
            ->options();

        $this->assertSame([['name' => '', 'data' => [5, null, ['x' => 1, 'y' => 2]]]], $series['series']);
        $this->assertSame(['Jan', ''], $series['xaxis']['categories']);
        $this->assertSame(['#222222'], $series['markers']['colors']);
        $this->assertSame(['#333333'], $series['stroke']['colors']);
    }

    #[Test]
    public function simple_charts_reject_text_values(): void
    {
        $this->expectException(TypeError::class);

        LarapexChart::pieChart()->addData(['n/a']); // @phpstan-ignore argument.type
    }

    #[Test]
    public function null_font_color_and_theme_are_omitted(): void
    {
        $options = $this->seriesChartThroughEverySetter()->setFontColor(null)->setTheme(null)->options();

        $this->assertArrayNotHasKey('foreColor', $options['chart']);
        $this->assertArrayNotHasKey('theme', $options);
    }

    #[Test]
    public function config_sets_the_defaults(): void
    {
        config(['larapex-charts' => ['font_family' => 'Inter', 'font_color' => null, 'colors' => ['#123456']]]);

        $options = LarapexChart::lineChart()->options();

        $this->assertSame('Inter', $options['chart']['fontFamily']);
        $this->assertArrayNotHasKey('foreColor', $options['chart']);
        $this->assertSame(['#123456'], $options['colors']);
    }

    #[Test]
    public function set_options_merge_over_the_generated_options_whatever_the_order(): void
    {
        $options = LarapexChart::lineChart()
            ->setOptions(['tooltip' => ['enabled' => false], 'chart' => ['toolbar' => ['tools' => ['zoom' => false]]], 'colors' => ['#111111', '#222222']])
            ->setOptions(['tooltip' => ['shared' => true, 'x' => []], 'xaxis' => [], 'annotations' => [], 'colors' => ['#333333']])
            ->setToolbar(true)
            ->setColors(['#444444'])
            ->options();

        $this->assertSame(['enabled' => false, 'shared' => true], $options['tooltip']);
        $this->assertSame(['show' => true, 'tools' => ['zoom' => false]], $options['chart']['toolbar']);
        $this->assertSame(['#333333'], $options['colors']);
        $this->assertArrayHasKey('labels', $options['xaxis']);
        $this->assertArrayNotHasKey('annotations', $options);
    }

    #[Test]
    public function an_empty_list_in_set_options_replaces_a_generated_list(): void
    {
        $options = LarapexChart::lineChart()
            ->setXAxis(['Jan'])
            ->addData([1])
            ->setOptions(['colors' => [], 'series' => [], 'xaxis' => ['categories' => []]])
            ->options();

        $this->assertSame([], $options['colors']);
        $this->assertSame([], $options['series']);
        $this->assertSame([], $options['xaxis']['categories']);
    }

    #[Test]
    public function option_objects_holding_only_empty_arrays_are_omitted(): void
    {
        $options = LarapexChart::lineChart()->setOptions(['annotations' => ['xaxis' => []]])->options();

        $this->assertArrayNotHasKey('annotations', $options);
    }

    #[Test]
    public function y_axis_bounds_of_an_empty_result_are_left_to_apexcharts(): void
    {
        $options = LarapexChart::lineChart()->setYAxis(0, collect([])->max())->options();

        $this->assertNull($options['yaxis']['max']);
    }

    #[Test]
    public function json_output_wraps_the_options(): void
    {
        $chart = $this->seriesChartThroughEverySetter();

        $this->assertEquals(['id' => $chart->id, 'options' => $chart->options()], $chart->toJson()->getData(true));
        $this->assertStringContainsString('\ufffd', (string) $chart->setTitle("\xB1")->toJson()->getContent());
    }

    #[Test]
    public function vue_output_lifts_the_component_props_from_the_merged_options(): void
    {
        $chart = $this->seriesChartThroughEverySetter()->setOptions([
            'chart' => ['height' => 240, 'width' => '50%', 'type' => 'line'],
            'series' => [['name' => 'Trend', 'type' => 'column', 'data' => [1]]],
        ]);
        $options = $chart->options();
        unset($options['series']);

        $this->assertSame([
            'height' => 240,
            'width' => '50%',
            'type' => 'line',
            'options' => $options,
            'series' => [['name' => 'Trend', 'type' => 'column', 'data' => [1]]],
        ], $chart->toVue());
    }

    #[Test]
    public function blade_output_mounts_the_escaped_options_in_the_container(): void
    {
        $chart = LarapexChart::lineChart()->setTitle('</script><script>alert("x")</script>')->addData([1, 2], 'Users');
        $chart->id = '1.sales"';

        $this->assertSame('<div id="1.sales&quot;"></div>', trim($chart->container()->render()));

        $script = (string) preg_replace('/\s+/', ' ', $chart->script()->render());
        $this->assertStringContainsString('var options = '.Js::from($chart->options())->toHtml().';', $script);
        $this->assertStringContainsString("new ApexCharts( document.getElementById('1.sales\\u0022'), options );", $script);
        $this->assertStringContainsString('chart.render();', $script);
        $this->assertSame(1, substr_count($script, '</script>'));
    }

    #[Test]
    public function charts_have_unique_ids(): void
    {
        $this->assertNotSame(LarapexChart::pieChart()->id, LarapexChart::pieChart()->id);
    }

    #[Test]
    public function cdn_major_matches_the_bundled_apexcharts(): void
    {
        $header = (string) file_get_contents(__DIR__.'/../stubs/public/apexcharts.js', length: 200);

        $bundledMajor = preg_replace('/^.*?ApexCharts v(\d+)\..*$/s', '$1', $header);

        $this->assertSame('https://cdn.jsdelivr.net/npm/apexcharts@'.$bundledMajor, Chart::cdn());
    }
}
